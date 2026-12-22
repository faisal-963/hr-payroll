<?php

namespace App\Services\Attendance;

use App\Enums\DayStatus;
use App\Enums\LeaveType;
use App\Models\Punch;
use App\Models\Shift;
use App\Support\Clock;
use Illuminate\Support\Collection;

/** The days of one person in a range, with the totals that the payroll is calculated from. */
class AttendanceSheet
{
    /** @var array<string, array<string, mixed>> */
    private array $days = [];

    /** @var array<string, int> */
    private array $totals = [
        'employed_days' => 0, 'present' => 0, 'absent' => 0, 'incomplete' => 0, 'leave' => 0, 'unpaid_leave' => 0,
        'late_minutes' => 0, 'early_minutes' => 0, 'charged_minutes' => 0, 'unpaid_minutes' => 0, 'extra_minutes' => 0, 'overtime_minutes' => 0, 'rest_overtime_minutes' => 0,
    ];

    /** @param Collection<int, Punch>|null $punches */
    public function add(string $day, DayResult $result, ?Collection $punches = null, ?Shift $shift = null, ?LeaveType $leave = null, ?string $holiday = null): void
    {
        $this->days[$day] = [
            'date' => $day,
            'status' => $result->status->value,
            'leave_type' => $leave?->value,
            'holiday' => $holiday,
            'shift' => $shift ? ['name' => $shift->name, 'starts_at' => $shift->starts_at, 'ends_at' => $shift->ends_at, 'is_flexible' => $shift->is_flexible] : null,
            'in' => $result->in === null ? null : Clock::time($result->in),
            'out' => $result->out === null ? null : Clock::time($result->out),
            'worked' => $result->worked,
            'late' => $result->late,
            'early' => $result->early,
            'charged' => $result->charged,
            'unpaid' => $result->unpaid,
            'extra' => $result->extra,
            'overtime' => $result->overtime,
            'punches' => ($punches ?? collect())->map(fn (Punch $punch) => [
                'id' => $punch->id,
                'at' => $punch->punched_at->format('Y-m-d H:i'),
                'manual' => $punch->punch_import_id === null,
            ])->all(),
        ];

        $status = $result->status;
        $this->totals['employed_days'] += $status === DayStatus::NotEmployed ? 0 : 1;
        $this->totals['late_minutes'] += $result->late;
        $this->totals['early_minutes'] += $result->early;
        $this->totals['charged_minutes'] += $result->charged;
        $this->totals['unpaid_minutes'] += $result->unpaid;
        $this->totals['extra_minutes'] += $result->extra;
        $this->totals[in_array($status, [DayStatus::Rest, DayStatus::Holiday], true) ? 'rest_overtime_minutes' : 'overtime_minutes'] += $result->overtime;

        match ($status) {
            DayStatus::Present, DayStatus::Working => $this->totals['present']++,
            DayStatus::Absent => $this->totals['absent']++,
            DayStatus::Incomplete => $this->totals['incomplete']++,
            DayStatus::Leave => $this->totals[$leave === LeaveType::Unpaid ? 'unpaid_leave' : 'leave']++,
            default => null,
        };
    }

    /** @return array<string, array<string, mixed>> */
    public function days(): array
    {
        return $this->days;
    }

    /** @return array<string, int> */
    public function totals(): array
    {
        return $this->totals;
    }
}
