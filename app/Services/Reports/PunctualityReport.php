<?php

namespace App\Services\Reports;

use App\Enums\DayStatus;
use App\Http\Resources\EmployeeResource;
use App\Models\Employee;
use App\Services\Attendance\AttendanceService;
use App\Support\Month;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/** Who came late or not at all in a month, and on which days of the week it happens. */
class PunctualityReport
{
    /** Days on which somebody should have been at work, and it is known whether they were. */
    private const EXPECTED = [DayStatus::Present->value, DayStatus::Absent->value, DayStatus::Incomplete->value];

    public function __construct(private AttendanceService $attendance) {}

    /**
     * @param  Collection<int, Employee>  $employees  with position.department
     * @return array{people: list<array<string, mixed>>, weekdays: list<array{weekday: int, late: int, absent: int}>}
     */
    public function of(Collection $employees, string $month): array
    {
        $sheets = $this->attendance->sheets($employees, ...Month::days($month));
        $weekdays = array_map(fn (int $weekday) => ['weekday' => $weekday, 'late' => 0, 'absent' => 0], range(0, 6)); // 0 is Sunday

        $people = $employees->map(function (Employee $employee) use ($sheets, &$weekdays) {
            $days = collect($sheets[$employee->id]->days())->whereIn('status', self::EXPECTED);
            $late = $days->where('late', '>', 0);
            $absent = $days->where('status', DayStatus::Absent->value);

            foreach (['late' => $late, 'absent' => $absent] as $what => $those) {
                foreach ($those as $day) {
                    $weekdays[CarbonImmutable::parse($day['date'])->dayOfWeek][$what]++;
                }
            }

            return [
                'employee' => EmployeeResource::ref($employee),
                'department' => $employee->position->department->name,
                'expected_days' => $days->count(),
                'late_days' => $late->count(),
                'late_minutes' => $late->sum('late'),
                'early_minutes' => $days->sum('early'),
                'absent_days' => $absent->count(),
            ];
        });

        return [
            'people' => $people->sortBy([['absent_days', 'desc'], ['late_minutes', 'desc'], ['employee.name', 'asc']])->values()->all(),
            'weekdays' => $weekdays,
        ];
    }
}
