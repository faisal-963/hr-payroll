<?php

namespace App\Support;

use App\Models\Setting;

/** The company's own rules. The values here apply until HR changes them on the Settings page. */
class Settings
{
    public const DEFAULTS = [
        'company_name' => 'Demo Company',
        'currency' => 'USD',
        'first_month' => null, // payroll starts here; set to the current month when it is first needed
        'days_per_month' => '30', // a day's pay is the basic salary divided by this
        'overtime_rate' => '1.50', // on a working day
        'rest_overtime_rate' => '2.00', // on a day off or a holiday
        'insurance_percent' => '0.00', // the employee's share, taken off the basic salary
        'advance_limit' => '2.00', // the most a person may owe, in basic salaries
        'carry_over_days' => '0', // the most unused annual leave that moves into the next year
        'alert_days' => '30', // how early to warn that a contract or document expires
    ];

    /** @var array<string, string|null>|null */
    private ?array $values = null;

    /** @return array<string, string|null> */
    public function all(): array
    {
        return $this->values ??= [...self::DEFAULTS, ...array_intersect_key(Setting::pluck('value', 'key')->all(), self::DEFAULTS)];
    }

    public function get(string $key): ?string
    {
        return $this->all()[$key];
    }

    /** "1.50" → 150: percentages and rates are calculated in whole hundredths, like money. */
    public function hundredths(string $key): int
    {
        return Money::toMinor($this->get($key));
    }

    /** @param array<string, string|int|null> $values */
    public function save(array $values): void
    {
        foreach (array_intersect_key($values, self::DEFAULTS) as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value === null ? null : (string) $value]);
        }
        $this->values = null;
    }
}
