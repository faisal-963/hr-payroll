<?php

namespace App\Http\Requests;

use App\Support\Clock;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ShiftRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('shifts')->ignore($this->route('shift'))],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'different:starts_at'],
            'break_minutes' => ['required', 'integer', 'between:0,240'],
            'grace_minutes' => ['required', 'integer', 'between:0,120'],
            'work_days' => ['required', 'array', 'min:1'],
            'work_days.*' => ['integer', 'distinct', 'between:0,6'],
            'is_flexible' => ['required', 'boolean'],
            'late_steps' => ['nullable', 'array', 'max:6'],
            'late_steps.*.after' => ['required', 'integer', 'distinct', 'between:1,960'],
            'late_steps.*.minutes' => ['required', 'integer', 'between:0,960'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $length = Clock::minutes($this->ends_at) - Clock::minutes($this->starts_at);
            if ($this->integer('break_minutes') >= $length + ($length < 0 ? Clock::DAY : 0)) {
                $validator->errors()->add('break_minutes', __('messages.shifts.long_break'));
            }
        }];
    }
}
