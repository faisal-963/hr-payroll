<?php

namespace App\Services\Requests;

use App\Enums\LeaveType;
use App\Enums\RequestKind;
use App\Enums\RequestStatus;
use App\Models\Employee;
use App\Models\StaffRequest;

/** Annual leave of one calendar year. In the year somebody joins they get the share of the months that are left. */
class LeaveBalance
{
    /** @return array{year: int, entitled: int, used: int, pending: int, left: int} */
    public function of(Employee $employee, int $year, ?StaffRequest $except = null): array
    {
        $months = match (true) {
            $employee->hired_on->year < $year => 12,
            $employee->hired_on->year === $year => 13 - $employee->hired_on->month,
            default => 0,
        };
        $entitled = (int) round($employee->annual_leave_days * $months / 12);

        $days = $employee->requests()
            ->where('kind', RequestKind::Leave)->where('leave_type', LeaveType::Annual)
            ->whereIn('status', [RequestStatus::Approved, RequestStatus::Pending])
            ->whereBetween('starts_on', ["{$year}-01-01", "{$year}-12-31"])
            ->when($except, fn ($q) => $q->whereKeyNot($except->id))
            ->groupBy('status')->selectRaw('status, sum(days) as total')->toBase()->pluck('total', 'status');
        $used = (int) $days->get('approved', 0);
        $pending = (int) $days->get('pending', 0);

        return ['year' => $year, 'entitled' => $entitled, 'used' => $used, 'pending' => $pending, 'left' => $entitled - $used - $pending];
    }
}
