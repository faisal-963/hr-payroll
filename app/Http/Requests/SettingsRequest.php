<?php

namespace App\Http\Requests;

use App\Support\Month;
use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:100'],
            'currency' => ['required', 'string', 'max:10'],
            'first_month' => ['required', 'regex:'.Month::PATTERN],
            'days_per_month' => ['required', 'integer', 'between:20,31'],
            'overtime_rate' => ['required', 'decimal:0,2', 'between:0,5'],
            'rest_overtime_rate' => ['required', 'decimal:0,2', 'between:0,5'],
            'insurance_percent' => ['required', 'decimal:0,2', 'between:0,50'],
            'advance_limit' => ['required', 'decimal:0,2', 'between:0,12'],
            'carry_over_days' => ['required', 'integer', 'between:0,60'],
            'alert_days' => ['required', 'integer', 'between:1,365'],
        ];
    }
}
