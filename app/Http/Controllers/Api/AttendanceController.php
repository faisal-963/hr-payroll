<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Punch;
use App\Services\Attendance\AttendanceService;
use App\Services\Payroll\PayrollLock;
use App\Support\Month;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AttendanceController extends Controller
{
    public function __construct(private AttendanceService $attendance, private PayrollLock $lock) {}

    /** The month as a grid: a page of people, with only the status of each day. */
    public function index(Request $request): JsonResponse
    {
        [$from, $to] = Month::days($month = $this->month($request));
        $search = $this->filter($request, 'search');

        $page = Employee::query()->visibleTo($request->user())->employedDuring($from, $to)
            ->with(['position.department', 'shift'])
            ->when($search !== null, fn ($q) => $q->whereAny(['name', 'code'], 'like', "%{$search}%"))
            ->when($this->filter($request, 'department_id'), fn ($q, $id) => $q->whereHas('position', fn ($q) => $q->where('department_id', $id)))
            ->orderBy('name')->orderBy('id')->paginate(20)->withQueryString();
        $sheets = $this->attendance->sheets($page->getCollection(), $from, $to);

        $page->through(fn (Employee $employee) => [
            'id' => $employee->id,
            'name' => $employee->name,
            'code' => $employee->code,
            'department' => $employee->position->department->name,
            'days' => array_map(fn (array $day) => [
                'date' => $day['date'], 'status' => $day['status'], 'late' => $day['late'] + $day['early'], 'overtime' => $day['overtime'],
            ], array_values($sheets[$employee->id]->days())),
            'totals' => $sheets[$employee->id]->totals(),
        ]);

        return response()->json($this->withMeta($page->toArray(), $month));
    }

    /** One person's month, day by day, with the fingerprints behind it. */
    public function show(Request $request, Employee $employee): JsonResponse
    {
        [$from, $to] = Month::days($month = $this->month($request));
        $sheet = $this->attendance->sheetFor($employee->load('shift'), $from, $to);

        return response()->json(['data' => [
            'employee' => ['id' => $employee->id, 'name' => $employee->name, 'code' => $employee->code],
            'month' => $month,
            'is_closed' => $this->lock->isClosed($month),
            'days' => array_values($sheet->days()),
            'totals' => $sheet->totals(),
        ]]);
    }

    /** A fingerprint the device missed. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'punched_at' => ['required', 'date_format:Y-m-d\TH:i', 'before_or_equal:now'],
        ]);
        $this->lock->ensureOpen($data['punched_at']);
        $punch = Punch::firstOrCreate(['employee_id' => $data['employee_id'], 'punched_at' => str_replace('T', ' ', $data['punched_at']).':00']);

        return response()->json(['data' => ['id' => $punch->id]], 201);
    }

    public function destroy(Punch $punch): Response
    {
        $this->lock->ensureOpen($punch->punched_at->toDateString());
        $punch->delete();

        return response()->noContent();
    }

    private function month(Request $request): string
    {
        $month = $this->filter($request, 'month');

        return $month !== null && preg_match(Month::PATTERN, $month) ? $month : Month::current();
    }

    /** The same shape as Laravel's paginated resources, which the tables on the screen expect. */
    private function withMeta(array $page, string $month): array
    {
        $rows = $page['data'];
        unset($page['data']);

        return ['data' => $rows, 'meta' => $page + ['month' => $month, 'is_closed' => $this->lock->isClosed($month)]];
    }
}
