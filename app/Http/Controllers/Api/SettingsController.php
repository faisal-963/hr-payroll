<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\SettingsRequest;
use App\Models\Payroll;
use App\Services\Payroll\PayrollService;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;

class SettingsController extends Controller
{
    public function __construct(private Settings $settings, private PayrollService $payroll) {}

    public function show(): JsonResponse
    {
        $this->payroll->firstMonth(); // fills it in the first time

        return response()->json(['data' => $this->settings->all(), 'meta' => ['last_closed' => Payroll::lastClosed()]]);
    }

    public function update(SettingsRequest $request): JsonResponse
    {
        if ($request->validated('first_month') !== $this->payroll->firstMonth() && Payroll::exists()) {
            throw new ConflictException(__('messages.payroll.first_month'));
        }
        $this->settings->save($request->validated());

        return $this->show();
    }
}
