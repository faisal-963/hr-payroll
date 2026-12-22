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
 *  - A shift can set its own price for lateness in steps: "later than 30 minutes costs two hours".
 *  - In a flexible shift it does not matter when somebody works, only that the hours are complete.
 *  - Time covered by an approved permission is neither late nor early. An unpaid permission is taken off by itself.
 *  - Overtime is paid only if it was approved and really worked: the smaller of the two.
 *  - On a day off or a holiday everything worked is extra time.
 */
final class DayCalculator
{
    /**
     * @param  list<int>  $punches  sorted
     * @param  list<array{int, int}>  $permissions  approved [from, to], paid or not
     * @param  list<array{int, int}>  $unpaid  those of them that are taken off the salary
     * @param  int  $approvedOvertime  minutes
     * @param  DayStatus|null  $off  Holiday, Rest or Leave when nobody expects this person today
     */
    public function calculate(ShiftRules $shift, array $punches, array $permissions = [], array $unpaid = [], int $approvedOvertime = 0, ?DayStatus $off = null): DayResult
    {
        $in = $punches[0] ?? null;
        $out = count($punches) > 1 && end($punches) > $in ? end($punches) : null;
        $worked = $out === null ? 0 : $this->withoutBreak($out - $in, $shift);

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

        [$late, $early, $extra] = $shift->flexible
            ? $this->hours($shift, $worked, $permissions)
            : $this->times($shift, $in, $out, $permissions);

        // Never more than the working time of the shift: missing all of it costs a day, not more.
        $charged = min($shift->costOf($late) + $early, $shift->net());

        return new DayResult(
            DayStatus::Present,
            $in,
            $out,
            $worked,
            late: $late,
            early: $early,
            charged: $charged,
            unpaid: min($this->covered($unpaid, $shift->start, $shift->end), $shift->net() - $charged),
            extra: $extra,
            overtime: min($extra, $approvedOvertime),
        );
    }

    /**
     * A day away from the device, of somebody who works remotely. Nobody can measure it, so what was agreed counts as done:
     * the shift was worked, and so was the overtime that was approved.
     */
    public function trusted(ShiftRules $shift, array $unpaid = [], int $approvedOvertime = 0, ?DayStatus $off = null): DayResult
    {
        return match ($off) {
            DayStatus::Leave => new DayResult($off),
            null => new DayResult(
                DayStatus::Present,
                worked: $shift->net() + $approvedOvertime,
                unpaid: min($this->covered($unpaid, $shift->start, $shift->end), $shift->net()),
                extra: $approvedOvertime,
                overtime: $approvedOvertime,
            ),
            default => new DayResult($off, worked: $approvedOvertime, extra: $approvedOvertime, overtime: $approvedOvertime),
        };
    }

    /** @return array{int, int, int} late, early and extra of a shift with fixed times */
    private function times(ShiftRules $shift, int $in, int $out, array $permissions): array
    {
        $late = max(0, $in - $shift->start) - $this->covered($permissions, $shift->start, $in);
        $late = $late > $shift->grace ? min($late, $shift->net()) : 0;
        $early = max(0, $shift->end - $out) - $this->covered($permissions, $out, $shift->end);

        return [$late, min($early, $shift->net() - $late), max(0, $out - max($shift->end, $in))];
    }

    /** @return array{int, int, int} the same for a flexible shift: nobody is late, but hours can be missing */
    private function hours(ShiftRules $shift, int $worked, array $permissions): array
    {
        $missing = max(0, $shift->net() - $worked - $this->covered($permissions, $shift->start, $shift->end));

        return [0, $missing > $shift->grace ? $missing : 0, max(0, $worked - $shift->net())];
    }

    /** Somebody who only came for an hour or two did not take the break. */
    private function withoutBreak(int $minutes, ShiftRules $shift): int
    {
        return $minutes * 2 > $shift->end - $shift->start ? $minutes - $shift->break : $minutes;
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
