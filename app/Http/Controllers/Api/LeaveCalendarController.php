<?php

namespace App\Http\Controllers\Api;

use App\Enums\RequestKind;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\EmployeeResource;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\StaffRequest;
use App\Support\Month;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Who is away in a month: one row for each person with leave, approved or still waiting for an answer. */
class LeaveCalendarController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $month = $request->validate(['month' => ['required', 'regex:'.Month::PATTERN]])['month'];
        [$from, $to] = Month::days($month);

        $leaves = fn ($query) => $query->where('kind', RequestKind::Leave)
            ->whereIn('status', [RequestStatus::Approved, RequestStatus::Pending])
            ->overlapping($from, $to)->orderBy('starts_on');

        $people = Employee::visibleTo($request->user())->whereHas('requests', $leaves)->with(['requests' => $leaves])->orderBy('name')->get();

        return response()->json([
            'data' => $people->map(fn (Employee $employee) => [
                'employee' => EmployeeResource::ref($employee),
                'leaves' => $employee->requests->map(fn (StaffRequest $leave) => [
                    'id' => $leave->id,
                    'type' => $leave->leave_type->value,
                    'status' => $leave->status->value,
                    'starts_on' => $leave->starts_on->toDateString(),
                    'ends_on' => $leave->ends_on->toDateString(),
                ]),
            ]),
            'meta' => ['holidays' => Holiday::whereBetween('date', [$from, $to])->get()->map(fn (Holiday $holiday) => ['date' => $holiday->date->toDateString(), 'name' => $holiday->name])],
        ]);
    }
}
