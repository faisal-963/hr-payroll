<?php

namespace App\Services\Payroll;

use App\Enums\AdjustmentKind;
use App\Exceptions\ConflictException;
use App\Models\Adjustment;
use App\Models\AdvanceInstalment;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\Payslip;
use App\Models\User;
use App\Services\Attendance\AttendanceService;
use App\Support\Month;
use App\Support\Settings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * An open month has no stored payslips: they are calculated from the current data whenever somebody looks,
 * so there is never a "recalculate" to forget. Closing the month stores them, and from then on they are read back.
 */
class PayrollService
{
    public function __construct(
        private AttendanceService $attendance,
        private PayrollCalculator $calculator,
        private Settings $settings,
    ) {}

    public function firstMonth(): string
    {
        if ($this->settings->get('first_month') === null) {
            $this->settings->save(['first_month' => Month::current()]);
        }

        return $this->settings->get('first_month');
    }

    /** Months are closed one after the other, so this is the only one that can be next. */
    public function nextToClose(): string
    {
        $last = Payroll::lastClosed();

        return $last === null ? $this->firstMonth() : Month::add($last, 1);
    }

    /** @return Collection<int, Payslip> Not saved: the month as it would be if it were closed now. */
    public function preview(string $month): Collection
    {
        [$from, $to] = Month::days($month);
        $employees = Employee::employedDuring($from, $to)->with(['position.department', 'shift', 'salaries'])->orderBy('name')->get();

        $sheets = $this->attendance->sheets($employees, $from, $to);
        $adjustments = Adjustment::where('month', $month)->orderBy('id')->get()->groupBy('employee_id');
        // Also what an earlier month could not hold back, because it was closed before the person had an advance.
        $advances = AdvanceInstalment::whereNull('payslip_id')->where('month', '<=', $month)
            ->join('requests', 'requests.id', '=', 'advance_instalments.request_id')
            ->groupBy('requests.employee_id')
            ->selectRaw('requests.employee_id, sum(advance_instalments.amount) as total')
            ->pluck('total', 'employee_id');

        $rules = [
            'days_per_month' => (int) $this->settings->get('days_per_month'),
            'overtime_rate' => $this->settings->hundredths('overtime_rate'),
            'rest_overtime_rate' => $this->settings->hundredths('rest_overtime_rate'),
            'insurance_percent' => $this->settings->hundredths('insurance_percent'),
        ];

        return $employees->map(function (Employee $employee) use ($month, $to, $sheets, $adjustments, $advances, $rules) {
            $mine = $adjustments->get($employee->id, collect());
            $amounts = fn (AdjustmentKind $kind) => $mine->where('kind', $kind)
                ->map(fn (Adjustment $a) => $a->only(['amount', 'minutes', 'reason']))->values()->all();
            $salary = $employee->salaryIn($month);
            $totals = $sheets[$employee->id]->totals();

            $result = $this->calculator->calculate(
                $salary->basic ?? 0, $salary->allowances ?? 0, (int) substr($to, -2), $employee->shift->netMinutes(), $totals,
                $amounts(AdjustmentKind::Bonus), $amounts(AdjustmentKind::Deduction), (int) $advances->get($employee->id, 0), $rules,
            );

            return (new Payslip($result + [
                'employee_id' => $employee->id,
                'attendance' => $totals,
                'profile' => [
                    'code' => $employee->code,
                    'name' => $employee->name,
                    'position' => $employee->position->title,
                    'department' => $employee->position->department->name,
                    'bank_name' => $employee->bank_name,
                    'bank_account' => $employee->bank_account,
                ],
            ]))->setRelation('employee', $employee);
        });
    }

    public function close(string $month, User $user): Payroll
    {
        if ($month !== $this->nextToClose()) {
            throw new ConflictException(__('messages.payroll.not_next', ['month' => $this->nextToClose()]));
        }
        if ($month >= Month::current()) {
            throw new ConflictException(__('messages.payroll.not_over', ['month' => $month]));
        }

        return DB::transaction(function () use ($month, $user) {
            $payroll = Payroll::create(['month' => $month, 'closed_by' => $user->id]); // unique: two people cannot close it at once
            $payslips = $this->preview($month);

            if ($below = $payslips->first(fn (Payslip $payslip) => $payslip->net < 0)) {
                throw new ConflictException(__('messages.payroll.negative', ['name' => $below->profile['name']]));
            }

            foreach ($payslips as $payslip) {
                $payroll->payslips()->save($payslip);
                AdvanceInstalment::whereNull('payslip_id')->where('month', '<=', $month)
                    ->whereHas('request', fn ($q) => $q->where('employee_id', $payslip->employee_id))
                    ->update(['payslip_id' => $payslip->id]);
            }

            return $payroll;
        });
    }

    /** The day the salaries were handed out, or null to take that back. */
    public function markPaid(string $month, ?string $day): void
    {
        Payroll::where('month', $month)->firstOrFail()->update(['paid_on' => $day]);
    }

    /** To correct a mistake. Only the last month, because the ones after it were built on it. */
    public function reopen(string $month): void
    {
        if ($month !== Payroll::lastClosed()) {
            throw new ConflictException(__('messages.payroll.only_last'));
        }
        if (Payroll::where('month', $month)->value('paid_on') !== null) {
            throw new ConflictException(__('messages.payroll.paid'));
        }

        DB::transaction(function () use ($month) {
            $payroll = Payroll::where('month', $month)->firstOrFail();
            AdvanceInstalment::whereIn('payslip_id', $payroll->payslips()->select('id'))->update(['payslip_id' => null]);
            $payroll->delete();
        });
    }
}
