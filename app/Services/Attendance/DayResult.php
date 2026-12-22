<?php

namespace App\Services\Attendance;

use App\Enums\DayStatus;

/** One day of one person, in minutes. */
final readonly class DayResult
{
    public function __construct(
        public DayStatus $status,
        public ?int $in = null, // minutes after midnight of the day the shift starts
        public ?int $out = null,
        public int $worked = 0,
        public int $late = 0,
        public int $early = 0, // left before the end
        public int $extra = 0, // stayed longer, or worked on a day off
        public int $overtime = 0, // the part of $extra that was approved, and so is paid
    ) {}
}
