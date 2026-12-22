<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VacancyRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'position_id' => ['required', 'integer', 'exists:positions,id'],
            'openings' => ['required', 'integer', 'min:1', 'max:999'],
            'is_open' => ['required', 'boolean'],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
