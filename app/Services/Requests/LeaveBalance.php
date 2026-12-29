<?php

namespace App\Services\Requests;

use App\Enums\LeaveType;
use App\Enums\RequestKind;
use App\Enums\RequestStatus;
use App\Models\Employee;
use App\Models\StaffRequest;
use App\Support\Settings;
use Illuminate\Support\Collection;

/**
 * Annual leave of one calendar year. In the year somebody joins they get the share of the months that are left.
 *
 * What is left at the end of a year moves into the next one, up to `carry_over_days` of the settings. Nothing is stored for
 * that: the years are worked out one after the other, so a leave corrected later is right everywhere. The first year is the
 * one the payroll starts in: the app does not know who was on leave in the years before it.
 */
class LeaveBalance
{
    public function __construct(private Settings $settings) {}

    /** @return array{year: int, entitled: int, carried: int, used: int, pending: int, left: int} */
    public function of(Employee $employee, int $year, ?StaffRequest $except = null): array
    {
        return $this->ofMany(new Collection([$employee]), $year, $except)[$employee->id];
    }

    /**
     * One query, however many people and years.
     *
     * @param  Collection<int, Employee>  $employees
     * @return array<int, array{year: int, entitled: int, carried: int, used: int, pending: int, left: int}> by employee id
     */
    public function ofMany(Collection $employees, int $year, ?StaffRequest $except = null): array
    {
        $first = $this->firstYear($year);
        $days = StaffRequest::whereIn('employee_id', $employees->pluck('id'))
            ->where('kind', RequestKind::Leave)->where('leave_type', LeaveType::Annual)
            ->whereIn('status', [RequestStatus::Approved, RequestStatus::Pending])
            ->whereBetween('starts_on', ["{$first}-01-01", "{$year}-12-31"])
            ->when($except, fn ($q) => $q->whereKeyNot($except->id))
            ->toBase()->get(['employee_id', 'status', 'starts_on', 'days'])
            ->groupBy(['employee_id', fn (object $leave) => (int) substr($leave->starts_on, 0, 4)]);

        return $employees->mapWithKeys(function (Employee $employee) use ($first, $year, $days) {
            $carried = 0;
            for ($y = $first; ; $y++) {
                $balance = $this->year($employee, $y, $carried, $days->get($employee->id)?->get($y) ?? collect());
                if ($y === $year) {
                    return [$employee->id => $balance];
                }
                $carried = min($this->limit(), max(0, $balance['left']));
            }
        })->all();
    }

    /**
     * How many days somebody can still ask for in a year. Fewer than what is left of it
     * when leave in the next year was already planned with the days that move there.
     */
    public function free(Employee $employee, int $year, ?StaffRequest $except = null): int
    {
        $next = $this->of($employee, $year + 1, $except);
        $promised = min($next['carried'], max(0, $next['used'] + $next['pending'] - $next['entitled']));

        return $this->of($employee, $year, $except)['left'] - $promised;
    }

    /** @param Collection<int, object> $leaves of this person in this year */
    private function year(Employee $employee, int $year, int $carried, Collection $leaves): array
    {
        $entitled = $this->entitled($employee, $year);
        $used = (int) $leaves->where('status', RequestStatus::Approved->value)->sum('days');
        $pending = (int) $leaves->where('status', RequestStatus::Pending->value)->sum('days');

        return ['year' => $year, 'entitled' => $entitled, 'carried' => $carried, 'used' => $used, 'pending' => $pending, 'left' => $entitled + $carried - $used - $pending];
    }

    /** Where to start counting to know what was carried into a year. */
    private function firstYear(int $year): int
    {
        $start = (int) $this->settings->get('first_month'); // "2026-02" → 2026, not set → 0

        return $this->limit() > 0 && $start > 0 ? min($start, $year) : $year;
    }

    private function limit(): int
    {
        return (int) $this->settings->get('carry_over_days');
    }

    private function entitled(Employee $employee, int $year): int
    {
        $months = match (true) {
            $employee->hired_on->year < $year => 12,
            $employee->hired_on->year === $year => 13 - $employee->hired_on->month,
            default => 0,
        };

        return (int) round($employee->annual_leave_days * $months / 12);
    }
}
