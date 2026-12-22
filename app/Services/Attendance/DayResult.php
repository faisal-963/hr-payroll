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
        public int $early = 0, // left before the end, or worked too few hours in a flexible shift
        public int $charged = 0, // what the two cost: normally their sum, but a shift can have its own steps
        public int $unpaid = 0, // permission that is taken off the salary
        public int $extra = 0, // stayed longer, or worked on a day off
        public int $overtime = 0, // the part of $extra that was approved, and so is paid
    ) {}
}
