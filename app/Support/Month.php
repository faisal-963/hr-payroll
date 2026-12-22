<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/** A calendar month written as "2026-12". */
final class Month
{
    public const PATTERN = '/^20\d{2}-(0[1-9]|1[0-2])$/';

    public static function current(): string
    {
        return now()->format('Y-m');
    }

    public static function add(string $month, int $months): string
    {
        return CarbonImmutable::createFromFormat('!Y-m', $month)->addMonthsNoOverflow($months)->format('Y-m');
    }

    /** @return array{string, string} First and last day. */
    public static function days(string $month): array
    {
        $first = CarbonImmutable::createFromFormat('!Y-m', $month);

        return [$first->toDateString(), $first->endOfMonth()->toDateString()];
    }

    /** @return list<string> Every day of the range, both ends included. */
    public static function range(string $from, string $to): array
    {
        $days = [];
        for ($day = CarbonImmutable::parse($from); $day->toDateString() <= $to; $day = $day->addDay()) {
            $days[] = $day->toDateString();
        }

        return $days;
    }
}
