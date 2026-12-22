<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdjustmentRequest;
use App\Http\Resources\EmployeeResource;
use App\Models\Adjustment;
use App\Services\Payroll\PayrollLock;
use App\Support\Money;
use App\Support\Month;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Bonuses and deductions that HR enters by hand for one month. */
class AdjustmentController extends Controller
{
    public function __construct(private PayrollLock $lock) {}

    public function index(Request $request): JsonResponse
    {
        $month = $this->filter($request, 'month') ?? Month::current();
        $rows = Adjustment::with('employee')->where('month', $month)->latest('id')->get();

        return response()->json(['data' => $rows->map(self::row(...)), 'meta' => ['is_closed' => $this->lock->isClosed($month)]]);
    }

    public function store(AdjustmentRequest $request): JsonResponse
    {
        $adjustment = Adjustment::create($this->data($request));

        return response()->json(['data' => self::row($adjustment->load('employee'))], 201);
    }

    public function update(AdjustmentRequest $request, Adjustment $adjustment): JsonResponse
    {
        $this->lock->ensureOpen($adjustment->month);
        $adjustment->update($this->data($request));

        return response()->json(['data' => self::row($adjustment->load('employee'))]);
    }

    public function destroy(Adjustment $adjustment): Response
    {
        $this->lock->ensureOpen($adjustment->month);
        $adjustment->delete();

        return response()->noContent();
    }

    private function data(AdjustmentRequest $request): array
    {
        $data = $request->validated();
        $this->lock->ensureOpen($data['month']);

        $amount = $data['amount'] ?? null;

        return ['amount' => $amount === null ? null : Money::toMinor($amount), 'minutes' => $data['minutes'] ?? null] + $data;
    }

    private static function row(Adjustment $adjustment): array
    {
        return [
            'id' => $adjustment->id,
            'employee' => EmployeeResource::ref($adjustment->employee),
            'month' => $adjustment->month,
            'kind' => $adjustment->kind->value,
            'amount' => $adjustment->amount === null ? null : Money::format($adjustment->amount),
            'minutes' => $adjustment->minutes,
            'reason' => $adjustment->reason,
        ];
    }
}
