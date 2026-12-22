<?php

namespace App\Services\Requests;

use App\Enums\LeaveType;
use App\Enums\RequestKind;
use App\Enums\RequestStatus;
use App\Exceptions\ConflictException;
use App\Models\AdvanceInstalment;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\Punch;
use App\Models\StaffRequest;
use App\Models\User;
use App\Services\Attendance\ShiftCalendar;
use App\Services\Payroll\PayrollLock;
use App\Support\Clock;
use App\Support\Money;
use App\Support\Month;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The life of a request: pending → approved, rejected or cancelled. Each rule is checked when it is sent and again when it is approved. */
class RequestService
{
    public function __construct(
        private PayrollLock $lock,
        private LeaveBalance $balance,
        private Settings $settings,
    ) {}

    /** @param array<string, mixed> $data */
    public function submit(Employee $employee, array $data): StaffRequest
    {
        $request = new StaffRequest(['employee_id' => $employee->id] + $data);
        $request->setRelation('employee', $employee);
        $this->complete($request);

        if ($request->kind !== RequestKind::Advance) {
            $this->lock->ensureOpen($request->starts_on->toDateString());
        }
        if ($problem = $this->problem($request)) {
            throw ValidationException::withMessages([$problem[0] => [$problem[1]]]);
        }

        $request->save();

        return $request;
    }

    public function approve(StaffRequest $request, User $user, ?string $note): StaffRequest
    {
        return $this->decide($request, $user, RequestStatus::Approved, $note, function (StaffRequest $request) {
            if ($request->kind !== RequestKind::Advance) {
                $this->lock->ensureOpen($request->starts_on->toDateString());
            }
            $this->complete($request); // a holiday may have been added since it was sent
            if ($problem = $this->problem($request)) {
                throw new ConflictException($problem[1]);
            }
            if ($request->kind === RequestKind::Advance) {
                $this->schedule($request);
            }
            if ($request->kind === RequestKind::Punch) {
                Punch::create(['employee_id' => $request->employee_id, 'punched_at' => $this->moment($request)]);
            }
        });
    }

    public function reject(StaffRequest $request, User $user, ?string $note): StaffRequest
    {
        return $this->decide($request, $user, RequestStatus::Rejected, $note);
    }

    /** People take back what is still waiting; HR can also undo something approved, as long as no closed month used it. */
    public function cancel(StaffRequest $request, User $user): StaffRequest
    {
        return DB::transaction(function () use ($request, $user) {
            $request = StaffRequest::lockForUpdate()->findOrFail($request->id);

            if ($request->status === RequestStatus::Approved && $user->isHr()) {
                if ($request->kind !== RequestKind::Advance) {
                    $this->lock->ensureOpen($request->starts_on->toDateString());
                } elseif ($request->schedule()->whereNotNull('payslip_id')->exists()) {
                    throw new ConflictException(__('messages.requests.advance_started'));
                }
                $request->schedule()->delete();
                if ($request->kind === RequestKind::Punch) {
                    Punch::where('employee_id', $request->employee_id)->where('punched_at', $this->moment($request))->whereNull('punch_import_id')->delete();
                }
            } elseif ($request->status !== RequestStatus::Pending) {
                throw new ConflictException(__('messages.requests.decided'));
            }

            $request->update(['status' => RequestStatus::Cancelled, 'decided_by' => $user->id, 'decided_at' => now()]);

            return $request;
        });
    }

    /** What this person still has to pay back, in cents. */
    public function owed(Employee $employee): int
    {
        return (int) AdvanceInstalment::whereNull('payslip_id')
            ->whereHas('request', fn ($q) => $q->where('employee_id', $employee->id))->sum('amount');
    }

    /** After a change of holidays or shifts: a leave may now cover more or fewer working days. Paid months stay as they were. */
    public function recountLeave(string $from, string $to, ?int $employeeId = null): void
    {
        $closed = Payroll::lastClosed();

        StaffRequest::when($closed, fn ($q) => $q->where('starts_on', '>=', Month::add($closed, 1).'-01'))->where('kind', RequestKind::Leave)->whereIn('status', [RequestStatus::Pending, RequestStatus::Approved])
            ->overlapping($from, $to)->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
            ->with('employee')->get()
            ->each(function (StaffRequest $request) {
                $this->complete($request);
                $request->save();
            });
    }

    /** Fills in what follows from the dates and times. */
    private function complete(StaffRequest $request): void
    {
        if ($request->kind === RequestKind::Leave) {
            [$from, $to] = [$request->starts_on->toDateString(), $request->ends_on->toDateString()];
            $calendar = new ShiftCalendar(new Collection([$request->employee]), $from, $to);
            $request->days = count(array_filter(Month::range($from, $to), fn (string $day) => $calendar->isWorkingDay($request->employee, $day)));
        } else {
            $request->ends_on = $request->starts_on;
        }

        if ($request->kind === RequestKind::Permission) {
            $minutes = Clock::minutes($request->to_time) - Clock::minutes($request->from_time);
            $request->minutes = $minutes > 0 ? $minutes : $minutes + Clock::DAY; // past midnight, on a night shift
        }
    }

    /** When the missing fingerprint of this request was. */
    private function moment(StaffRequest $request): string
    {
        return "{$request->starts_on->toDateString()} {$request->from_time}:00";
    }

    /** @return array{string, string}|null The form field and the reason, or null when nothing speaks against it. */
    private function problem(StaffRequest $request): ?array
    {
        $employee = $request->employee;
        [$from, $to] = [$request->starts_on->toDateString(), $request->ends_on->toDateString()];

        if ($request->kind === RequestKind::Advance) {
            $limit = intdiv(($employee->salaryIn(Month::current())->basic ?? 0) * $this->settings->hundredths('advance_limit'), 100);
            $left = max(0, $limit - $this->owed($employee));

            return $request->amount > $left ? ['amount', __('messages.requests.advance_limit', ['amount' => Money::format($left)])] : null;
        }

        if (! $employee->employedOn($from) || ! $employee->employedOn($to)) {
            return ['starts_on', __('messages.requests.not_employed')];
        }

        if ($request->kind === RequestKind::Punch) {
            return match (true) {
                $this->moment($request) > now()->toDateTimeString() => ['from_time', __('messages.requests.future_punch')],
                $employee->punches()->where('punched_at', $this->moment($request))->exists() => ['from_time', __('messages.requests.known_punch')],
                default => null,
            };
        }

        if ($request->kind === RequestKind::Permission && $request->minutes >= $employee->shift->end() - $employee->shift->start()) {
            return ['to_time', __('messages.requests.whole_shift')];
        }

        if ($request->kind !== RequestKind::Leave) {
            return null;
        }

        if ($request->days === 0) {
            return ['ends_on', __('messages.requests.no_working_days')];
        }

        $overlaps = $employee->requests()->where('kind', RequestKind::Leave)
            ->whereIn('status', [RequestStatus::Pending, RequestStatus::Approved])
            ->when($request->exists, fn ($q) => $q->whereKeyNot($request->id))
            ->overlapping($from, $to)->exists();
        if ($overlaps) {
            return ['starts_on', __('messages.requests.overlap')];
        }

        if ($request->leave_type === LeaveType::Annual) {
            if ($request->starts_on->year !== $request->ends_on->year) {
                return ['ends_on', __('messages.requests.two_years')]; // each year has its own balance
            }
            $left = $this->balance->of($employee, $request->starts_on->year, $request->exists ? $request : null)['left'];
            if ($request->days > $left) {
                return ['ends_on', __('messages.requests.balance', ['days' => $request->days, 'left' => $left])];
            }
        }

        return null;
    }

    /** Equal instalments; the cents that do not divide go to the first one. A month that is already paid is skipped. */
    private function schedule(StaffRequest $request): void
    {
        $first = $request->starts_on->format('Y-m');
        $closed = Payroll::lastClosed();
        if ($closed !== null && $first <= $closed) {
            $first = Month::add($closed, 1);
        }

        $each = intdiv($request->amount, $request->instalments);
        for ($i = 0; $i < $request->instalments; $i++) {
            $request->schedule()->create([
                'month' => Month::add($first, $i),
                'amount' => $i === 0 ? $request->amount - $each * ($request->instalments - 1) : $each,
            ]);
        }
    }

    /** The row is locked first, so two people deciding at the same moment cannot both succeed. */
    private function decide(StaffRequest $request, User $user, RequestStatus $status, ?string $note, ?callable $first = null): StaffRequest
    {
        return DB::transaction(function () use ($request, $user, $status, $note, $first) {
            $request = StaffRequest::with(['employee.salaries', 'employee.shift'])->lockForUpdate()->findOrFail($request->id);

            if ($request->status !== RequestStatus::Pending) {
                throw new ConflictException(__('messages.requests.decided'));
            }
            if ($first) {
                $first($request);
            }

            $request->fill(['status' => $status, 'decided_by' => $user->id, 'decided_at' => now(), 'decision_note' => $note])->save();

            return $request;
        });
    }
}
