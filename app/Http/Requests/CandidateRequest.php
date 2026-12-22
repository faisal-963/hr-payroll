<?php

namespace App\Http\Requests;

use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;

class CandidateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'source' => ['nullable', 'string', 'max:100'],
            'interview_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'expected_salary' => ['nullable', 'decimal:0,2', 'min:0', 'max:9999999'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** @return array<string, mixed> */
    public function candidateData(): array
    {
        $data = $this->validated();
        $salary = $data['expected_salary'] ?? null;

        return ['expected_salary' => $salary === null ? null : Money::toMinor($salary)] + $data;
    }
}
