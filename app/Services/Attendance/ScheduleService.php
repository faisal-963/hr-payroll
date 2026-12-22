<?php

namespace App\Services\Attendance;

use App\Exceptions\ConflictException;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Services\Payroll\PayrollLock;
use App\Services\Requests\RequestService;
use App\Support\Month;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Shifts, who works them for a while, and holidays. Leave is counted in working days, so a change here recounts it. */
class ScheduleService
{
    public function __construct(private PayrollLock $lock, private RequestService $requests) {}

    /** @param array{shift_id: int, employee_ids: list<int>, starts_on: string, ends_on: string} $data */
    public function assign(array $data): void
    {
        $this->lock->ensureOpen($data['starts_on']);

        DB::transaction(function () use ($data) {
            foreach ($data['employee_ids'] as $id) {
                ShiftAssignment::create(['employee_id' => $id] + $data);
                $this->requests->recountLeave($data['starts_on'], $data['ends_on'], $id);
            }
        });
    }

    public function unassign(ShiftAssignment $assignment): void
    {
        $this->lock->ensureOpen($assignment->starts_on->toDateString());

        DB::transaction(function () use ($assignment) {
            $assignment->delete();
            $this->requests->recountLeave($assignment->starts_on->toDateString(), $assignment->ends_on->toDateString(), $assignment->employee_id);
        });
    }

    /** @param array<string, mixed> $data */
    public function updateShift(Shift $shift, array $data): void
    {
        DB::transaction(function () use ($shift, $data) {
            $shift->update($data);
            if ($shift->wasChanged('work_days')) {
                $this->requests->recountLeave('0000-01-01', '9999-12-31');
            }
        });
    }

    public function deleteShift(Shift $shift): void
    {
        if (Employee::where('shift_id', $shift->id)->exists() || ShiftAssignment::where('shift_id', $shift->id)->exists()) {
            throw new ConflictException(__('messages.shifts.used', ['name' => $shift->name]));
        }
        $shift->delete();
    }

    /** @return Collection<int, Holiday> one for each day, so a single day can be taken back */
    public function addHoliday(string $from, string $to, string $name): Collection
    {
        $this->lock->ensureOpen($from);
        if ($taken = Holiday::whereBetween('date', [$from, $to])->orderBy('date')->first()) {
            throw ValidationException::withMessages(['date' => [__('messages.holidays.taken', ['date' => $taken->date->toDateString(), 'name' => $taken->name])]]);
        }

        return DB::transaction(function () use ($from, $to, $name) {
            $holidays = collect(Month::range($from, $to))->map(fn (string $day) => Holiday::create(['date' => $day, 'name' => $name]));
            $this->requests->recountLeave($from, $to);

            return $holidays;
        });
    }

    public function removeHoliday(Holiday $holiday): void
    {
        $date = $holiday->date->toDateString();
        $this->lock->ensureOpen($date);

        DB::transaction(function () use ($holiday, $date) {
            $holiday->delete();
            $this->requests->recountLeave($date, $date);
        });
    }
}
