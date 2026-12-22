<?php

namespace App\Http\Resources;

use App\Models\Payslip;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The same shape for a stored payslip and for the preview of an open month, which has no id yet.
 *
 * @mixin Payslip
 */
class PayslipResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'month' => $this->whenLoaded('payroll', fn () => $this->payroll->month),
            'profile' => $this->profile,
            'attendance' => $this->attendance,
            'gross' => Money::format($this->gross),
            'deductions' => Money::format($this->deductions),
            'net' => Money::format($this->net),
            'lines' => array_map(fn (array $line) => ['amount' => Money::format($line['amount'])] + $line, $this->lines),
        ];
    }
}
