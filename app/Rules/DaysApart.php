<?php

namespace App\Rules;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Throwable;

/** A mistyped year (2062 for 2026) would otherwise create a range of decades. */
class DaysApart implements DataAwareRule, ValidationRule
{
    private array $data = [];

    public function __construct(private string $from, private int $max) {}

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            $days = CarbonImmutable::parse($this->data[$this->from] ?? '')->diffInDays(CarbonImmutable::parse($value));
        } catch (Throwable) {
            return; // the date rules report it
        }

        if ($days >= $this->max) {
            $fail('messages.too_long')->translate(['days' => $this->max]);
        }
    }
}
