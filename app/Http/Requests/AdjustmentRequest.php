<?php

namespace App\Http\Requests;

use App\Enums\AdjustmentKind;
use App\Support\Month;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdjustmentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'month' => ['required', 'regex:'.Month::PATTERN],
            'kind' => ['required', Rule::enum(AdjustmentKind::class)],
            'amount' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999'],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }
}
