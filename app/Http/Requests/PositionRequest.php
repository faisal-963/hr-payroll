<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PositionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'title' => ['required', 'string', 'max:255', Rule::unique('positions')->where('department_id', $this->input('department_id'))->ignore($this->route('position'))],
            'headcount' => ['required', 'integer', 'min:0', 'max:9999'],
        ];
    }
}
