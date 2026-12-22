<?php

namespace App\Http\Requests;

use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;

/** The public form. It only asks for what says something about the work: no age, religion or marital status. */
class ApplicationRequest extends FormRequest
{
    public function rules(): array
    {
        $year = ['nullable', 'integer', 'between:1950,2100'];

        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'expected_salary' => ['nullable', 'decimal:0,2', 'min:0', 'max:9999999'],
            'available_from' => ['nullable', 'date_format:Y-m-d'],
            'message' => ['nullable', 'string', 'max:2000'],
            'education' => ['nullable', 'array', 'max:5'],
            'education.*.degree' => ['required', 'string', 'max:150'],
            'education.*.school' => ['nullable', 'string', 'max:150'],
            'education.*.year' => $year,
            'experience' => ['nullable', 'array', 'max:8'],
            'experience.*.title' => ['required', 'string', 'max:150'],
            'experience.*.company' => ['nullable', 'string', 'max:150'],
            'experience.*.from' => $year,
            'experience.*.to' => $year, // empty: still there
            'cv' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ];
    }

    /** @return array<string, mixed> */
    public function applicationData(): array
    {
        $data = $this->safe()->except('cv');
        $salary = $data['expected_salary'] ?? null;

        return ['expected_salary' => $salary === null ? null : Money::toMinor($salary)] + $data;
    }
}
