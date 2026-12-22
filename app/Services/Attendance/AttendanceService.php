<?php

namespace App\Services\Attendance;

use App\Enums\DayStatus;
use App\Enums\RequestKind;
use App\Enums\RequestStatus;
use App\Enums\WorkMode;
use App\Models\Employee;
use App\Models\Punch;
use App\Models\Shift;
use App\Models\StaffRequest;
use App\Support\Clock;
use App\Support\Month;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Collects everything that decides a day (shift, holiday, leave, permission, fingerprints) and has DayCalculator judge it. */
class AttendanceService
{
    public function __construct(private DayCalculator $calculator) {}

    /**
     * One sheet per employee. Five queries, no matter how many people or days.
     *
     * @param  Collection<int, Employee>  $employees
     * @return array<int, AttendanceSheet> by employee id
     */
    public function sheets(Collection $employees, string $from, string $to): array
    {
        // One day more on both sides: a night shift ends on the next day, and the days around decide whose fingerprint it is.
        $before = CarbonImmutable::parse($from)->subDay()->toDateString();
        $after = CarbonImmutable::parse($to)->addDay()->toDateString();

        $calendar = new ShiftCalendar($employees, $before, $after);
        $punches = Punch::whereIn('employee_id', $employees->modelKeys())
            ->whereBetween('punched_at', ["{$before} 00:00:00", CarbonImmutable::parse($after)->addDay()->format('Y-m-d H:i:s')])
            ->orderBy('punched_at')->get(['id', 'employee_id', 'punched_at', 'punch_import_id'])->groupBy('employee_id');
        $requests = StaffRequest::whereIn('employee_id', $employees->modelKeys())
            ->where('status', RequestStatus::Approved)
            ->whereIn('kind', [RequestKind::Leave, RequestKind::Permission, RequestKind::Overtime])
            ->overlapping($from, $to)->get()->groupBy('employee_id');

        $sheets = [];
        foreach ($employees as $employee) {
            $sheets[$employee->id] = $this->sheet(
                $employee, $calendar, $punches->get($employee->id, collect()), $requests->get($employee->id, collect()), $from, $to,
            );
        }

        return $sheets;
    }

    public function sheetFor(Employee $employee, string $from, string $to): AttendanceSheet
    {
        return $this->sheets(new \Illuminate\Database\Eloquent\Collection([$employee]), $from, $to)[$employee->id];
    }

    private function sheet(Employee $employee, ShiftCalendar $calendar, Collection $punches, Collection $requests, string $from, string $to): AttendanceSheet
    {
        $sheet = new AttendanceSheet;
        $now = CarbonImmutable::now();
        $byDate = $punches->groupBy(fn (Punch $punch) => $punch->punched_at->toDateString());

        foreach (Month::range($from, $to) as $day) {
            if (! $employee->employedOn($day)) {
                $sheet->add($day, new DayResult(DayStatus::NotEmployed));

                continue;
            }

            $midnight = CarbonImmutable::parse($day);
            $shift = $calendar->shift($employee, $day);
            [$earliest, $latest] = $this->window($employee, $calendar, $midnight, $shift);

            $mine = collect();
            $minutes = [];
            foreach ([-1, 0, 1] as $offset) {
                foreach ($byDate->get($midnight->addDays($offset)->toDateString(), []) as $punch) {
                    $minute = $offset * Clock::DAY + $punch->punched_at->hour * 60 + $punch->punched_at->minute;
                    if ($minute >= $earliest && $minute < $latest) {
                        $mine->push($punch);
                        $minutes[] = $minute;
                    }
                }
            }

            $today = $requests->filter(fn (StaffRequest $r) => $r->starts_on->toDateString() <= $day && $day <= $r->ends_on->toDateString());
            $leave = $today->firstWhere('kind', RequestKind::Leave);
            $holiday = $calendar->holiday($day);
            // A holiday or a day off inside a leave is not a day of leave.
            $off = match (true) {
                $holiday !== null => DayStatus::Holiday,
                $calendar->isRestDay($employee, $day) => DayStatus::Rest,
                $leave !== null => DayStatus::Leave,
                default => null,
            };

            $rules = $shift->rules();
            $times = fn (Collection $permissions) => $permissions->map(fn (StaffRequest $r) => $this->permission($r, $shift))->values()->all();
            $permissions = $times($today->where('kind', RequestKind::Permission));
            $unpaid = $times($today->where('kind', RequestKind::Permission)->where('is_paid', false));
            $overtime = (int) $today->where('kind', RequestKind::Overtime)->sum('minutes');
            $judge = fn (array $minutes) => $this->calculator->calculate($rules, $minutes, $permissions, $unpaid, $overtime, $off);

            $away = $employee->work_mode === WorkMode::Remote || ($employee->work_mode === WorkMode::Hybrid && $minutes === []);
            // In a flexible shift somebody can still come late in the day.
            $over = $midnight->setTime(0, $shift->is_flexible ? $latest : $shift->end())->isBefore($now);

            if ($away && $over) {
                $result = $this->calculator->trusted($rules, $unpaid, $overtime, $off);
            } elseif ($off !== null || $over) {
                $result = $judge($minutes);
            } elseif ($away && $midnight->setTime(0, $shift->start())->isBefore($now)) {
                $result = new DayResult(DayStatus::Working);
            } elseif ($minutes === []) {
                $result = new DayResult(DayStatus::Upcoming); // nobody is absent at nine in the morning
            } else {
                // Still at work: only the arrival can be judged, as if they stay until the end.
                $result = new DayResult(DayStatus::Working, $minutes[0], late: $judge([$minutes[0], max($shift->end(), $minutes[0] + 1)])->late);
            }

            $sheet->add($day, $result, $mine, $shift, $off === DayStatus::Leave ? $leave->leave_type : null, $holiday);
        }

        return $sheet;
    }

    /**
     * Which fingerprints belong to a day: the border between two days is halfway between the end of one shift
     * and the start of the next. So a night shift keeps its 06:00 departure, although that is already tomorrow.
     *
     * @return array{int, int}
     */
    private function window(Employee $employee, ShiftCalendar $calendar, CarbonImmutable $day, Shift $shift): array
    {
        $yesterday = $calendar->shift($employee, $day->subDay()->toDateString());
        $tomorrow = $calendar->shift($employee, $day->addDay()->toDateString());

        return [
            intdiv($yesterday->end() - Clock::DAY + $shift->start(), 2),
            intdiv($shift->end() + Clock::DAY + $tomorrow->start(), 2),
        ];
    }

    /** @return array{int, int} */
    private function permission(StaffRequest $request, Shift $shift): array
    {
        [$from, $to] = [Clock::minutes($request->from_time), Clock::minutes($request->to_time)];

        // 02:00 during a night shift is in the second half of it.
        if ($shift->end() > Clock::DAY && $from < $shift->start() && $from + Clock::DAY < $shift->end()) {
            $from += Clock::DAY;
        }

        return [$from, $to < $from ? $to + Clock::DAY : $to];
    }
}
