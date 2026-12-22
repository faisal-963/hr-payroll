<?php

namespace App\Http\Requests;

use App\Support\Month;
use Illuminate\Foundation\Http\FormRequest;

class SalaryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'from_month' => ['required', 'regex:'.Month::PATTERN, 'after_or_equal:'.$this->route('employee')->hired_on->format('Y-m')],
            'basic' => ['required', 'decimal:0,2', 'min:0', 'max:9999999'],
            'allowances' => ['required', 'decimal:0,2', 'min:0', 'max:9999999'],
        ];
    }
}
