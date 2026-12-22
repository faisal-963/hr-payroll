<?php

namespace App\Support;

/** Times of day as minutes after midnight, so attendance is plain arithmetic: "09:30" is 570. */
final class Clock
{
    public const DAY = 1440;

    public static function minutes(string $time): int
    {
        [$hours, $minutes] = explode(':', $time);

        return (int) $hours * 60 + (int) $minutes;
    }

    /** 570 → "09:30". A time after midnight at the end of a night shift is 1500 → "01:00". */
    public static function time(int $minutes): string
    {
        $minutes = (($minutes % self::DAY) + self::DAY) % self::DAY;

        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
