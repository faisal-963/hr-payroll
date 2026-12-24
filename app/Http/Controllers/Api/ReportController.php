<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EmployeeResource;
use App\Models\AdvanceInstalment;
use App\Models\Employee;
use App\Services\Reports\HeadcountReport;
use App\Services\Reports\PayrollCost;
use App\Services\Reports\PunctualityReport;
use App\Services\Requests\LeaveBalance;
use App\Support\Money;
use App\Support\Month;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /** The annual leave of everybody the user may see. */
    public function leave(Request $request, LeaveBalance $balance): JsonResponse
    {
        $year = (int) ($this->filter($request, 'year') ?? now()->year);
        $employees = Employee::visibleTo($request->user())->employedDuring("{$year}-01-01", "{$year}-12-31")
            ->when($year === now()->year, fn ($q) => $q->employedDuring(now()->toDateString(), "{$year}-12-31")) // who has left has no leave to plan
            ->orderBy('name')->get();
        $balances = $balance->ofMany($employees, $year);

        return response()->json(['data' => $employees->map(fn (Employee $employee) => [
            'employee' => EmployeeResource::ref($employee),
            'hired_on' => $employee->hired_on->toDateString(),
        ] + $balances[$employee->id])]);
    }

    /** What each person has been advanced, what is due in one month, and what is left after that. */
    public function advances(Request $request): JsonResponse
    {
        $month = $this->month($request);

        // Only advances that still have something to pay back in or after that month.
        $rows = AdvanceInstalment::with('request.employee')->whereIn('request_id', AdvanceInstalment::where('month', '>=', $month)->select('request_id'))->get()
            ->groupBy('request.employee_id')
            ->map(function ($parts) use ($month) {
                return [
                    'employee' => EmployeeResource::ref($parts->first()->request->employee),
                    'total' => (int) $parts->sum('amount'),
                    'before' => (int) $parts->where('month', '<', $month)->sum('amount'),
                    'due' => (int) $parts->where('month', $month)->sum('amount'),
                    'left' => (int) $parts->where('month', '>', $month)->sum('amount'),
                ];
            })
            ->sortBy('employee.name')->values();
        $money = fn (array $row) => self::money($row, ['total', 'before', 'due', 'left']);

        return response()->json([
            'data' => $rows->map($money),
            'meta' => ['month' => $month, 'totals' => $money(['total' => $rows->sum('total'), 'before' => $rows->sum('before'), 'due' => $rows->sum('due'), 'left' => $rows->sum('left')])],
        ]);
    }

    /** Lateness and absence of everybody the user may see. */
    public function punctuality(Request $request, PunctualityReport $report): JsonResponse
    {
        $month = $this->month($request);
        $employees = Employee::visibleTo($request->user())->employedDuring(...Month::days($month))->with(['position.department', 'shift'])->get();

        return response()->json(['data' => $report->of($employees, $month)]);
    }

    /** What the salaries of a month cost, by department. */
    public function payrollCost(Request $request, PayrollCost $report): JsonResponse
    {
        ['months' => $months, 'departments' => $departments] = $report->of($this->month($request));

        return response()->json(['data' => [
            'months' => array_map(fn (array $row) => self::money($row, ['cost']), $months),
            'departments' => array_map(fn (array $row) => self::money($row, ['overtime', 'bonus', 'cost', 'before']), $departments),
        ]]);
    }

    public function headcount(HeadcountReport $report): JsonResponse
    {
        return response()->json(['data' => $report->lastYear()]);
    }

    private function month(Request $request): string
    {
        $month = $this->filter($request, 'month');

        return $month !== null && preg_match(Month::PATTERN, $month) ? $month : Month::current();
    }

    /** @param list<string> $keys the amounts of the row, which leave the API as "1250.00" */
    private static function money(array $row, array $keys): array
    {
        foreach ($keys as $key) {
            $row[$key] = $row[$key] === null ? null : Money::format($row[$key]);
        }

        return $row;
    }
}
