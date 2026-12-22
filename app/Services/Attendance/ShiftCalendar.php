<?php

namespace App\Services\Attendance;

use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Who works which shift on which day. Loaded once for a group of people and a range of days,
 * then answered from memory: a month of attendance asks it thousands of times.
 */
class ShiftCalendar
{
    /** @var Collection<int, Shift> */
    private Collection $shifts;

    /** @var Collection<int, Collection<int, ShiftAssignment>> by employee, the newest first */
    private Collection $assignments;

    /** @var Collection<string, string> date → name */
    private Collection $holidays;

    /** @param Collection<int, Employee> $employees */
    public function __construct(Collection $employees, string $from, string $to)
    {
        $this->shifts = Shift::all()->keyBy('id');
        $this->assignments = ShiftAssignment::whereIn('employee_id', $employees->modelKeys())
            ->where('starts_on', '<=', $to)->where('ends_on', '>=', $from)
            ->orderByDesc('id')->get()->groupBy('employee_id');
        $this->holidays = Holiday::whereBetween('date', [$from, $to])->get()
            ->mapWithKeys(fn (Holiday $holiday) => [$holiday->date->toDateString() => $holiday->name]);
    }

    /** A temporary assignment wins over the usual shift; of two assignments, the one made last. */
    public function shift(Employee $employee, string $day): Shift
    {
        $assignment = $this->assignments->get($employee->id)?->first(
            fn (ShiftAssignment $a) => $a->starts_on->toDateString() <= $day && $day <= $a->ends_on->toDateString(),
        );

        return $this->shifts[$assignment?->shift_id ?? $employee->shift_id];
    }

    public function holiday(string $day): ?string
    {
        return $this->holidays->get($day);
    }

    public function isRestDay(Employee $employee, string $day): bool
    {
        return ! in_array(CarbonImmutable::parse($day)->dayOfWeek, $this->shift($employee, $day)->work_days, true);
    }

    public function isWorkingDay(Employee $employee, string $day): bool
    {
        return $this->holiday($day) === null && ! $this->isRestDay($employee, $day);
    }
}
