<?php

namespace App\Http\Requests;

use App\Enums\LeaveType;
use App\Enums\RequestKind;
use App\Rules\DaysApart;
use App\Support\Money;
use App\Support\Month;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Leave, permission, overtime, advance or a missing fingerprint: `kind` decides which fields are needed. */
class SubmitRequest extends FormRequest
{
    public function rules(): array
    {
        $day = ['required', 'date_format:Y-m-d'];
        $time = ['required', 'date_format:H:i'];

        return [
            'kind' => ['required', Rule::enum(RequestKind::class)],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'], // HR only; everybody else asks for themselves
            'reason' => ['nullable', 'string', 'max:500'],
        ] + match (RequestKind::tryFrom((string) $this->input('kind'))) {
            RequestKind::Leave => [
                'leave_type' => ['required', Rule::enum(LeaveType::class)],
                'starts_on' => $day,
                'ends_on' => [...$day, 'after_or_equal:starts_on', new DaysApart('starts_on', 366)],
            ],
            RequestKind::Permission => ['starts_on' => $day, 'from_time' => $time, 'to_time' => [...$time, 'different:from_time'], 'is_paid' => ['required', 'boolean']],
            RequestKind::Overtime => ['starts_on' => $day, 'minutes' => ['required', 'integer', 'between:15,960']],
            RequestKind::Advance => [
                'amount' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999'],
                'instalments' => ['required', 'integer', 'between:1,24'],
                'first_month' => ['required', 'regex:'.Month::PATTERN, 'after_or_equal:'.Month::current(), 'before_or_equal:'.Month::add(Month::current(), 12)],
            ],
            RequestKind::Punch => ['starts_on' => $day, 'from_time' => $time],
            default => [],
        };
    }

    /** @return array<string, mixed> */
    public function requestData(): array
    {
        $data = $this->safe()->except('employee_id');

        if ($data['kind'] === RequestKind::Advance->value) {
            $data['amount'] = Money::toMinor($data['amount']);
            $data['starts_on'] = $data['first_month'].'-01';
            unset($data['first_month']);
        }

        return $data;
    }
}
