<?php

namespace App\Services\Payroll;

/**
 * One payslip from plain numbers: no database, so every rule can be tested on its own.
 * Amounts are whole cents and every line is rounded once, half up, so the lines always add up to the total.
 *
 *  - A day's pay is basic ÷ days per month (30 by default); a minute's pay is that ÷ the working minutes of the shift.
 *  - Somebody who joined or left during the month gets the share of the calendar days they were employed.
 *  - Absence, unpaid leave, lateness and leaving early are taken off the basic salary, not off the allowances.
 *  - A bonus or a deduction is an amount, or working time that is worth what the person earns in it.
 */
final class PayrollCalculator
{
    /**
     * @param  array<string, int>  $attendance  AttendanceSheet::totals()
     * @param  list<array{amount: int|null, minutes: int|null, reason: string}>  $bonuses
     * @param  list<array{amount: int|null, minutes: int|null, reason: string}>  $penalties
     * @param  array{days_per_month: int, overtime_rate: int, rest_overtime_rate: int, insurance_percent: int}  $rules  rates in hundredths
     * @return array{gross: int, deductions: int, net: int, lines: list<array<string, mixed>>}
     */
    public function calculate(int $basic, int $allowances, int $calendarDays, int $shiftMinutes, array $attendance, array $bonuses, array $penalties, int $advance, array $rules): array
    {
        $employed = $attendance['employed_days'];
        $minuteParts = $rules['days_per_month'] * max(1, $shiftMinutes);
        $days = fn (int $count) => self::divide($basic * $count, $rules['days_per_month']);
        $time = fn (int $minutes, int $rate = 100) => self::divide($basic * $minutes * $rate, $minuteParts * 100);
        $adjustment = fn (string $code, int $sign, array $a) => self::line($code, $sign * ($a['amount'] ?? $time($a['minutes'])), $a['minutes'] ?? null, 'minutes', $a['reason']);

        $earnedBasic = self::divide($basic * $employed, $calendarDays);

        $lines = [
            self::line('basic', $earnedBasic, $employed < $calendarDays ? $employed : null, 'days'),
            self::line('allowances', self::divide($allowances * $employed, $calendarDays)),
            self::line('overtime', $time($attendance['overtime_minutes'], $rules['overtime_rate']), $attendance['overtime_minutes'], 'minutes'),
            self::line('rest_overtime', $time($attendance['rest_overtime_minutes'], $rules['rest_overtime_rate']), $attendance['rest_overtime_minutes'], 'minutes'),
            ...array_map(fn (array $bonus) => $adjustment('bonus', 1, $bonus), $bonuses),
            self::line('absence', -$days($attendance['absent']), $attendance['absent'], 'days'),
            self::line('unpaid_leave', -$days($attendance['unpaid_leave']), $attendance['unpaid_leave'], 'days'),
            self::line('lateness', -$time($attendance['charged_minutes']), $attendance['charged_minutes'], 'minutes'),
            self::line('unpaid_permission', -$time($attendance['unpaid_minutes']), $attendance['unpaid_minutes'], 'minutes'),
            ...array_map(fn (array $penalty) => $adjustment('deduction', -1, $penalty), $penalties),
            self::line('insurance', -self::divide($earnedBasic * $rules['insurance_percent'], 10_000), $rules['insurance_percent'], 'percent'),
            self::line('advance', -$advance),
        ];
        // An empty line says nothing. The basic salary always stays, even when it is zero.
        $lines = array_values(array_filter($lines, fn (array $line) => $line['amount'] !== 0 || $line['code'] === 'basic'));

        $amounts = array_column($lines, 'amount');
        $gross = array_sum(array_filter($amounts, fn (int $amount) => $amount > 0));
        $deductions = -array_sum(array_filter($amounts, fn (int $amount) => $amount < 0));

        return ['gross' => $gross, 'deductions' => $deductions, 'net' => $gross - $deductions, 'lines' => $lines];
    }

    /** @return array{code: string, amount: int, quantity: int|null, unit: string|null, note: string|null} */
    private static function line(string $code, int $amount, ?int $quantity = null, ?string $unit = null, ?string $note = null): array
    {
        return ['code' => $code, 'amount' => $amount, 'quantity' => $quantity, 'unit' => $quantity === null ? null : $unit, 'note' => $note];
    }

    /** Whole-number division, rounded half up. */
    private static function divide(int $value, int $by): int
    {
        return intdiv(2 * $value + $by, 2 * $by);
    }
}
