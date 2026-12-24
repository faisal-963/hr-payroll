<?php

namespace App\Services;

use App\Enums\CandidateStage;
use App\Enums\DayStatus;
use App\Http\Resources\EmployeeResource;
use App\Models\Candidate;
use App\Models\Document;
use App\Models\Employee;
use App\Models\Handover;
use App\Models\Payslip;
use App\Models\User;
use App\Models\Vacancy;
use App\Services\Attendance\AttendanceService;
use App\Services\Payroll\PayrollService;
use App\Services\Requests\LeaveBalance;
use App\Support\Clock;
use App\Support\Money;
use App\Support\Month;
use App\Support\Settings;

/** What needs attention today: for HR and managers about their people, for everybody about themselves. */
class DashboardService
{
    private const SHOWN = 8;

    public function __construct(
        private AttendanceService $attendance,
        private PayrollService $payroll,
        private LeaveBalance $balance,
        private Settings $settings,
    ) {}

    /** @return array<string, mixed> */
    public function for(User $user): array
    {
        $user->loadMissing('employee.shift');

        return [
            'team' => $user->isHr() || $user->leadsTeam() ? $this->team($user) : null,
            'hr' => $user->isHr() ? $this->hr() : null,
            'mine' => $user->employee ? $this->mine($user->employee) : null,
        ];
    }

    private function team(User $user): array
    {
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        // Fingerprints can still be corrected in months that are not closed; older than last month is no longer news.
        $since = max($this->payroll->nextToClose(), Month::add(Month::current(), -1)).'-01';

        $people = Employee::visibleTo($user)->employedDuring($since, $today)->with('shift')
            ->when(! $user->isHr(), fn ($q) => $q->whereKeyNot($user->employee->id)) // a manager's own day is in "mine"
            ->orderBy('name')->get();
        $sheets = $this->attendance->sheets($people, $since, $today);

        $counts = ['here' => 0, 'late' => 0, 'missing' => 0, 'leave' => 0];
        $away = $fix = [];
        $current = 0;

        foreach ($people as $person) {
            $days = $sheets[$person->id]->days();
            $now = $days[$today];
            $state = $this->state($now);

            if ($now['status'] !== DayStatus::NotEmployed->value) {
                $current++;
            }
            if ($state !== null) {
                $counts[$state]++;
            }
            if (in_array($state, ['late', 'missing', 'leave'], true)) {
                $away[] = EmployeeResource::ref($person) + ['state' => $state, 'late' => $now['late'], 'leave_type' => $now['leave_type']];
            }
            foreach ($days as $date => $day) {
                if ($day['status'] === DayStatus::Incomplete->value && $date <= $yesterday) {
                    $fix[] = ['employee' => EmployeeResource::ref($person), 'date' => $date, 'at' => $day['in']];
                }
            }
        }
        usort($fix, fn (array $a, array $b) => $b['date'] <=> $a['date']);

        return ['headcount' => $current, 'today' => $counts, 'away' => $away, 'to_fix' => array_slice($fix, 0, self::SHOWN), 'to_fix_count' => count($fix)];
    }

    /** Which group a person belongs to right now. Null: nothing to say yet, or nobody expects them today. */
    private function state(array $day): ?string
    {
        $status = DayStatus::from($day['status']);
        $shiftStarted = $day['shift'] !== null && ! $day['shift']['is_flexible'] && now()->hour * 60 + now()->minute > Clock::minutes($day['shift']['starts_at']) + 30;

        return match (true) {
            $status === DayStatus::Leave => 'leave',
            $status === DayStatus::Absent, $status === DayStatus::Upcoming && $shiftStarted => 'missing',
            $day['late'] > 0 => 'late',
            $day['in'] !== null, in_array($status, [DayStatus::Present, DayStatus::Working], true) => 'here', // also from home
            default => null,
        };
    }

    private function hr(): array
    {
        $today = now()->toDateString();
        $limit = now()->addDays((int) $this->settings->get('alert_days'))->toDateString();

        $documents = Document::with(['employee', 'type'])->whereNotNull('expires_on')->where('expires_on', '<=', $limit)
            ->whereHas('employee', fn ($q) => $q->employedDuring($today, $today))->orderBy('expires_on')->get();
        $interviews = Candidate::with('vacancy.position')->whereIn('stage', [CandidateStage::Applied, CandidateStage::Interview])
            ->whereBetween('interview_at', [now()->startOfDay(), now()->addDays(7)->endOfDay()])->orderBy('interview_at')->get();

        return [
            'documents' => $documents->take(self::SHOWN)->map(fn (Document $d) => EmployeeResource::document($d) + ['employee' => EmployeeResource::ref($d->employee)])->values(),
            'documents_count' => $documents->count(),
            'interviews' => $interviews->map(fn (Candidate $c) => [
                'id' => $c->id, 'name' => $c->name, 'vacancy_id' => $c->vacancy_id, 'position' => $c->vacancy->position->title,
                'interview_at' => $c->interview_at->format('Y-m-d\TH:i'),
            ]),
            'equipment_to_collect' => Handover::toCollect()->count(),
            'open_vacancies' => Vacancy::where('is_open', true)->count(),
            'next_to_close' => $this->payroll->nextToClose(),
            'can_close' => $this->payroll->nextToClose() < Month::current(),
        ];
    }

    private function mine(Employee $employee): array
    {
        $today = now()->toDateString();
        $sheet = $this->attendance->sheetFor($employee, Month::current().'-01', $today);
        $payslip = Payslip::with('payroll')->where('employee_id', $employee->id)->latest('payroll_id')->first();

        return [
            'employee_id' => $employee->id,
            'today' => $sheet->days()[$today],
            'month' => $sheet->totals(),
            'balance' => $this->balance->of($employee, now()->year),
            'payslip' => $payslip ? ['id' => $payslip->id, 'month' => $payslip->payroll->month, 'net' => Money::format($payslip->net)] : null,
        ];
    }
}
