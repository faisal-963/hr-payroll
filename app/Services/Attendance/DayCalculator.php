<?php

namespace App\Services\Attendance;

use App\Enums\DayStatus;

/**
 * Turns the fingerprints of one day into lateness and overtime. No database and no clock in here, only numbers:
 * every time is in minutes after midnight of the day the shift starts, so a night shift 22:00–06:00 is 1320 to 1800
 * and leaving at 05:50 is 1790.
 *
 * The rules:
 *  - The first fingerprint is the arrival and the last one is the departure; those in between are ignored.
 *  - Arriving within the grace time is not late. After it, the whole delay counts, not only the part beyond it.
 *  - Time covered by an approved permission is neither late nor early.
 *  - Overtime is paid only if it was approved and really worked: the smaller of the two.
 *  - On a day off or a holiday everything worked is extra time.
 */
final class DayCalculator
{
    /**
     * @param  list<int>  $punches  sorted
     * @param  list<array{int, int}>  $permissions  approved [from, to]
     * @param  int  $approvedOvertime  minutes
     * @param  DayStatus|null  $off  Holiday, Rest or Leave when nobody expects this person today
     */
    public function calculate(int $start, int $end, int $break, int $grace, array $punches, array $permissions = [], int $approvedOvertime = 0, ?DayStatus $off = null): DayResult
    {
        $in = $punches[0] ?? null;
        $out = count($punches) > 1 && end($punches) > $in ? end($punches) : null;
        $worked = $out === null ? 0 : $this->withoutBreak($out - $in, $break, $end - $start);

        if ($off === DayStatus::Leave) {
            return new DayResult($off, $in, $out, $worked);
        }

        if ($off !== null) {
            return new DayResult($off, $in, $out, $worked, extra: $worked, overtime: min($worked, $approvedOvertime));
        }

        if ($in === null) {
            return new DayResult(DayStatus::Absent);
        }

        // One fingerprint does not say whether it was the arrival or the departure, so nothing is taken off for it.
        if ($out === null) {
            return new DayResult(DayStatus::Incomplete, $in);
        }

        // Never more than the working time of the shift: missing all of it costs a day, not more.
        $limit = $end - $start - $break;
        $late = max(0, $in - $start) - $this->covered($permissions, $start, $in);
        $late = $late > $grace ? min($late, $limit) : 0;
        $early = max(0, $end - $out) - $this->covered($permissions, $out, $end);
        $extra = max(0, $out - max($end, $in));

        return new DayResult(
            DayStatus::Present,
            $in,
            $out,
            $worked,
            late: $late,
            early: min($early, $limit - $late),
            extra: $extra,
            overtime: min($extra, $approvedOvertime),
        );
    }

    /** Somebody who only came for an hour or two did not take the break. */
    private function withoutBreak(int $minutes, int $break, int $shift): int
    {
        return $minutes * 2 > $shift ? $minutes - $break : $minutes;
    }

    /**
     * How many minutes between $from and $to the permissions cover. They are merged first,
     * so two that overlap do not count the same minute twice.
     */
    private function covered(array $permissions, int $from, int $to): int
    {
        sort($permissions);
        $covered = 0;
        $reached = $from;

        foreach ($permissions as [$start, $end]) {
            $covered += max(0, min($end, $to) - max($start, $reached));
            $reached = max($reached, $end);
        }

        return $covered;
    }
}
