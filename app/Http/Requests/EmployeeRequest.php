<?php

namespace App\Http\Requests;

use App\Enums\WorkMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Also used to hire a candidate. The salary is only part of a new employee; later it has its own history. */
class EmployeeRequest extends FormRequest
{
    public function rules(): array
    {
        $employee = $this->route('employee');

        return [
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9-]+$/', Rule::unique('employees')->ignore($employee)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'position_id' => ['required', 'integer', 'exists:positions,id'],
            'manager_id' => ['nullable', 'integer', 'exists:employees,id'],
            'shift_id' => ['required', 'integer', 'exists:shifts,id'],
            'work_mode' => ['required', Rule::enum(WorkMode::class)],
            'hired_on' => ['required', 'date_format:Y-m-d'],
            'left_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:hired_on'],
            'annual_leave_days' => ['required', 'integer', 'between:0,60'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ] + ($employee ? [] : [
            'basic' => ['required', 'decimal:0,2', 'min:0', 'max:9999999'],
            'allowances' => ['nullable', 'decimal:0,2', 'min:0', 'max:9999999'],
        ]);
    }
}
