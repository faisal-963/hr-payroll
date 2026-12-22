<?php

namespace App\Services\Attendance;

/** What a shift asks of a day, in minutes after midnight of the day it starts. */
final readonly class ShiftRules
{
    /** @param list<array{after: int, minutes: int}> $lateSteps later than `after` costs `minutes`; empty: lateness costs exactly itself */
    public function __construct(
        public int $start,
        public int $end,
        public int $break = 0,
        public int $grace = 0,
        public bool $flexible = false,
        public array $lateSteps = [],
    ) {}

    /** Working time without the break. */
    public function net(): int
    {
        return $this->end - $this->start - $this->break;
    }

    /** What a delay takes off the salary: the highest step it passed, or itself when there is none. */
    public function costOf(int $late): int
    {
        $cost = $late;
        $passed = 0;
        foreach ($this->lateSteps as ['after' => $after, 'minutes' => $minutes]) {
            if ($late > $after && $after >= $passed) {
                [$cost, $passed] = [$minutes, $after];
            }
        }

        return $cost;
    }
}
