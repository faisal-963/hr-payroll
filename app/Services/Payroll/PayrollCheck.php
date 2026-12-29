<?php

namespace App\Services\Payroll;

use App\Models\Payslip;
use Illuminate\Support\Collection;

/**
 * What somebody should look at before a month is closed: payslips that cannot be right, and those that differ a lot
 * from the month before, with the lines that made the difference. Like the calculator it knows no database.
 */
final class PayrollCheck
{
    /** From this difference on, in percent of the month before, a payslip is worth a look. */
    public const CHANGE_PERCENT = 10;

    /** How many lines are named as the reason of a change, the biggest first. */
    private const REASONS = 3;

    /** The most urgent first, which is also the order of the list. */
    private const URGENCY = ['negative', 'no_salary', 'never_present', 'no_bank_account', 'changed', 'first', 'gone'];

    /**
     * @param  Collection<int, Payslip>  $payslips  the month to be closed
     * @param  Collection<int, Payslip>|null  $before  the month before, or null when there is none to compare with
     * @return list<array{employee_id: int, name: string, findings: list<array<string, mixed>>}> only people with a finding
     */
    public function findings(Collection $payslips, ?Collection $before): array
    {
        $previous = $before?->keyBy('employee_id');

        $people = $payslips->map(fn (Payslip $payslip) => self::person($payslip, array_filter([
            $payslip->net < 0 ? ['code' => 'negative'] : null,
            self::amounts($payslip)['basic'] === 0 ? ['code' => 'no_salary'] : null,
            self::neverPresent($payslip->attendance) ? ['code' => 'never_present', 'days' => $payslip->attendance['absent']] : null,
            ($payslip->profile['bank_account'] ?? '') === '' ? ['code' => 'no_bank_account'] : null,
            $previous === null ? null : self::comparison($payslip, $previous->get($payslip->employee_id)),
        ])));
        $gone = $before?->whereNotIn('employee_id', $payslips->pluck('employee_id'))->map(fn (Payslip $payslip) => self::person($payslip, [['code' => 'gone']])) ?? [];

        return $people->concat($gone)->filter(fn (array $person) => $person['findings'] !== [])
            ->sortBy(fn (array $person) => array_search($person['findings'][0]['code'], self::URGENCY, true))->values()->all();
    }

    /** A new person, or a difference that is big enough to be explained. */
    private static function comparison(Payslip $payslip, ?Payslip $before): ?array
    {
        if ($before === null) {
            return ['code' => 'first'];
        }

        $difference = $payslip->net - $before->net;
        if ($difference === 0 || abs($difference) * 100 < abs($before->net) * self::CHANGE_PERCENT) {
            return null;
        }

        return [
            'code' => 'changed',
            'difference' => $difference,
            'percent' => $before->net > 0 ? (int) round($difference * 100 / $before->net) : null, // of nothing there is no percent
            'reasons' => self::reasons(self::amounts($payslip), self::amounts($before)),
        ];
    }

    /**
     * The net is the sum of the lines, so the lines that differ are the whole explanation.
     *
     * @param  array<string, int>  $now
     * @param  array<string, int>  $before
     * @return list<array{code: string, difference: int}>
     */
    private static function reasons(array $now, array $before): array
    {
        return collect($now + $before)->keys()
            ->map(fn (string $code) => ['code' => $code, 'difference' => ($now[$code] ?? 0) - ($before[$code] ?? 0)])
            ->filter(fn (array $reason) => $reason['difference'] !== 0)
            ->sortByDesc(fn (array $reason) => abs($reason['difference']))
            ->take(self::REASONS)->values()->all();
    }

    /** @return array<string, int> Two bonuses are one amount here. */
    private static function amounts(Payslip $payslip): array
    {
        return collect($payslip->lines)->groupBy('code')->map->sum('amount')->all();
    }

    /** Absent on every working day: more often a file that was not imported than a person who never came. */
    private static function neverPresent(array $attendance): bool
    {
        return $attendance['absent'] > 0 && $attendance['present'] + $attendance['incomplete'] + $attendance['leave'] + $attendance['unpaid_leave'] === 0;
    }

    /** @param array<int, array<string, mixed>> $findings */
    private static function person(Payslip $payslip, array $findings): array
    {
        return ['employee_id' => $payslip->employee_id, 'name' => $payslip->profile['name'], 'findings' => array_values($findings)];
    }
}
