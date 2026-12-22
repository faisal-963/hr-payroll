<?php

namespace App\Services\Requests;

use App\Enums\LeaveType;
use App\Enums\RequestKind;
use App\Enums\RequestStatus;
use App\Models\Employee;
use App\Models\StaffRequest;
use Illuminate\Support\Collection;

/** Annual leave of one calendar year. In the year somebody joins they get the share of the months that are left. */
class LeaveBalance
{
    /** @return array{year: int, entitled: int, used: int, pending: int, left: int} */
    public function of(Employee $employee, int $year, ?StaffRequest $except = null): array
    {
        return $this->ofMany(new Collection([$employee]), $year, $except)[$employee->id];
    }

    /**
     * One query, however many people.
     *
     * @param  Collection<int, Employee>  $employees
     * @return array<int, array{year: int, entitled: int, used: int, pending: int, left: int}> by employee id
     */
    public function ofMany(Collection $employees, int $year, ?StaffRequest $except = null): array
    {
        $days = StaffRequest::whereIn('employee_id', $employees->pluck('id'))
            ->where('kind', RequestKind::Leave)->where('leave_type', LeaveType::Annual)
            ->whereIn('status', [RequestStatus::Approved, RequestStatus::Pending])
            ->whereBetween('starts_on', ["{$year}-01-01", "{$year}-12-31"])
            ->when($except, fn ($q) => $q->whereKeyNot($except->id))
            ->groupBy('employee_id', 'status')->selectRaw('employee_id, status, sum(days) as total')->toBase()->get()->groupBy('employee_id');

        return $employees->mapWithKeys(function (Employee $employee) use ($year, $days) {
            $mine = $days->get($employee->id, collect())->pluck('total', 'status');
            $entitled = $this->entitled($employee, $year);
            $used = (int) $mine->get('approved', 0);
            $pending = (int) $mine->get('pending', 0);

            return [$employee->id => ['year' => $year, 'entitled' => $entitled, 'used' => $used, 'pending' => $pending, 'left' => $entitled - $used - $pending]];
        })->all();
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
