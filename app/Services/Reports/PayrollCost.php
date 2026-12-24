<?php

namespace App\Services\Reports;

use App\Models\Payroll;
use App\Models\Payslip;
use App\Services\Payroll\PayrollService;
use App\Support\Month;
use Illuminate\Support\Collection;

/** What the salaries cost the company: by department in one month, and in total over half a year. */
class PayrollCost
{
    private const MONTHS = 6;

    /** Taken off the net salary, but the company pays it all the same: to the insurance now, or as an advance before. */
    private const STILL_PAID = ['insurance', 'advance'];

    public function __construct(private PayrollService $payroll) {}

    /** @return array{months: list<array<string, mixed>>, departments: list<array<string, mixed>>} amounts in minor units */
    public function of(string $month): array
    {
        $byMonth = collect(range(1 - self::MONTHS, 0))->map(fn (int $offset) => Month::add($month, $offset))
            ->filter(fn (string $one) => $one >= $this->payroll->firstMonth())
            ->mapWithKeys(fn (string $one) => [$one => $this->payslips($one)]);
        $before = $byMonth->get(Month::add($month, -1), collect())->groupBy('profile.department');

        return [
            'months' => $byMonth->map(fn (Collection $payslips, string $one) => [
                'month' => $one, 'people' => $payslips->count(), 'cost' => $payslips->sum($this->cost(...)),
            ])->values()->all(),
            'departments' => $byMonth->get($month, collect())->groupBy('profile.department')->map(fn (Collection $payslips, string $name) => [
                'name' => $name,
                'people' => $payslips->count(),
                'overtime' => $this->sum($payslips, ['overtime', 'rest_overtime']),
                'bonus' => $this->sum($payslips, ['bonus']),
                'cost' => $payslips->sum($this->cost(...)),
                'before' => $before->has($name) ? $before[$name]->sum($this->cost(...)) : null,
            ])->sortByDesc('cost')->values()->all(),
        ];
    }

    /** @return Collection<int, Payslip> as they were stored, or as they would be if the month were closed now */
    private function payslips(string $month): Collection
    {
        return Payroll::where('month', $month)->first()?->payslips ?? $this->payroll->preview($month);
    }

    private function cost(Payslip $payslip): int
    {
        return $payslip->net - $this->sum(collect([$payslip]), self::STILL_PAID); // these lines are negative
    }

    /** @param list<string> $codes */
    private function sum(Collection $payslips, array $codes): int
    {
        return $payslips->flatMap->lines->whereIn('code', $codes)->sum('amount');
    }
}
