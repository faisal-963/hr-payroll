<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssignShiftRequest;
use App\Http\Requests\ShiftRequest;
use App\Http\Resources\EmployeeResource;
use App\Models\Holiday;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Rules\DaysApart;
use App\Services\Attendance\ScheduleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Shifts, temporary assignments and public holidays. */
class ScheduleController extends Controller
{
    public function __construct(private ScheduleService $schedule) {}

    public function shifts(): JsonResponse
    {
        $today = now()->toDateString();
        $shifts = Shift::withCount(['employees' => fn ($q) => $q->employedDuring($today, $today)])->orderBy('starts_at')->get();

        return response()->json(['data' => $shifts->map(fn (Shift $shift) => self::shift($shift) + ['employees' => $shift->employees_count])]);
    }

    public function storeShift(ShiftRequest $request): JsonResponse
    {
        return response()->json(['data' => self::shift(Shift::create($request->validated()))], 201);
    }

    public function updateShift(ShiftRequest $request, Shift $shift): JsonResponse
    {
        $this->schedule->updateShift($shift, $request->validated());

        return response()->json(['data' => self::shift($shift)]);
    }

    public function destroyShift(Shift $shift): Response
    {
        $this->schedule->deleteShift($shift);

        return response()->noContent();
    }

    /** Assignments that are running or still to come. */
    public function assignments(): JsonResponse
    {
        $assignments = ShiftAssignment::with(['employee', 'shift'])->where('ends_on', '>=', now()->startOfMonth()->toDateString())
            ->orderBy('starts_on')->orderBy('id')->get();

        return response()->json(['data' => $assignments->map(fn (ShiftAssignment $a) => [
            'id' => $a->id,
            'employee' => EmployeeResource::ref($a->employee),
            'shift' => ['id' => $a->shift->id, 'name' => $a->shift->name],
            'starts_on' => $a->starts_on->toDateString(),
            'ends_on' => $a->ends_on->toDateString(),
        ])]);
    }

    public function assign(AssignShiftRequest $request): JsonResponse
    {
        $this->schedule->assign($request->validated());

        return response()->json(['data' => ['count' => count($request->validated('employee_ids'))]], 201);
    }

    public function unassign(ShiftAssignment $assignment): Response
    {
        $this->schedule->unassign($assignment);

        return response()->noContent();
    }

    public function holidays(Request $request): JsonResponse
    {
        $year = (int) ($this->filter($request, 'year') ?? now()->year);

        return response()->json(['data' => Holiday::whereBetween('date', ["{$year}-01-01", "{$year}-12-31"])->orderBy('date')->get()->map(self::holiday(...))]);
    }

    public function storeHoliday(Request $request): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'last_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date', new DaysApart('date', 31)],
            'name' => ['required', 'string', 'max:255'],
        ]);

        return response()->json(['data' => $this->schedule->addHoliday($data['date'], $data['last_date'] ?? $data['date'], $data['name'])->map(self::holiday(...))], 201);
    }

    public function destroyHoliday(Holiday $holiday): Response
    {
        $this->schedule->removeHoliday($holiday);

        return response()->noContent();
    }

    private static function shift(Shift $shift): array
    {
        return $shift->only(['id', 'name', 'starts_at', 'ends_at', 'break_minutes', 'grace_minutes', 'work_days', 'is_flexible', 'late_steps']) + ['net_minutes' => $shift->netMinutes()];
    }

    private static function holiday(Holiday $holiday): array
    {
        return ['id' => $holiday->id, 'date' => $holiday->date->toDateString(), 'name' => $holiday->name];
    }
}
