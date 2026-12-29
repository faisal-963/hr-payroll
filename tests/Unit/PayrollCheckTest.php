<?php

namespace Tests\Unit;

use App\Models\Payslip;
use App\Services\Payroll\PayrollCheck;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/** Amounts are cents. Payslips are only made up here, never saved. */
class PayrollCheckTest extends TestCase
{
    /** @param array<string, int> $amounts by line */
    private function payslip(int $id, array $amounts, array $attendance = [], string $account = '1'): Payslip
    {
        return new Payslip([
            'employee_id' => $id,
            'net' => array_sum($amounts),
            'lines' => array_map(fn (string $code, int $amount) => ['code' => $code, 'amount' => $amount], array_keys($amounts), $amounts),
            'attendance' => $attendance + ['present' => 20, 'absent' => 0, 'incomplete' => 0, 'leave' => 0, 'unpaid_leave' => 0],
            'profile' => ['name' => "Person {$id}", 'bank_account' => $account],
        ]);
    }

    /** @return list<array<string, mixed>> the findings of one person */
    private function of(Payslip $now, ?Payslip $before = null): array
    {
        return (new PayrollCheck)->findings(collect([$now]), $before ? collect([$before]) : null)[0]['findings'] ?? [];
    }

    #[Test]
    public function an_ordinary_month_has_no_findings(): void
    {
        $this->assertSame([], $this->of($this->payslip(1, ['basic' => 90000])));
        $this->assertSame([], $this->of($this->payslip(1, ['basic' => 90000]), $this->payslip(1, ['basic' => 90000])));
        $this->assertSame([], $this->of($this->payslip(1, ['basic' => 90000, 'bonus' => 8999]), $this->payslip(1, ['basic' => 90000]))); // just under 10%
    }

    #[Test]
    public function what_cannot_be_right(): void
    {
        $this->assertSame(['negative', 'no_salary'], array_column($this->of($this->payslip(1, ['basic' => 0, 'deduction' => -100])), 'code'));
        $this->assertSame([['code' => 'no_bank_account']], $this->of($this->payslip(1, ['basic' => 90000], account: '')));
        $this->assertSame([['code' => 'never_present', 'days' => 22]], $this->of($this->payslip(1, ['basic' => 90000], ['present' => 0, 'absent' => 22])));
        $this->assertSame([], $this->of($this->payslip(1, ['basic' => 90000], ['present' => 0, 'absent' => 2, 'leave' => 20]))); // was on leave
    }

    #[Test]
    public function a_big_change_comes_with_its_three_biggest_reasons(): void
    {
        $now = $this->payslip(1, ['basic' => 90000, 'absence' => -15000, 'lateness' => -200, 'advance' => -10000]);
        $before = $this->payslip(1, ['basic' => 90000, 'overtime' => 1000]);

        // 64800 after 91000: −26200, which is 28.8%
        $this->assertSame([[
            'code' => 'changed', 'difference' => -26200, 'percent' => -29,
            'reasons' => [['code' => 'absence', 'difference' => -15000], ['code' => 'advance', 'difference' => -10000], ['code' => 'overtime', 'difference' => -1000]],
        ]], $this->of($now, $before));
        $this->assertNull($this->of($now, $this->payslip(1, ['basic' => 0]))[0]['percent']); // of nothing there is no percent
    }

    #[Test]
    public function people_who_are_new_or_gone_come_last(): void
    {
        $found = (new PayrollCheck)->findings(
            collect([$this->payslip(1, ['basic' => 100]), $this->payslip(2, ['basic' => 90000]), $this->payslip(3, ['basic' => 90000], account: '')]),
            collect([$this->payslip(2, ['basic' => 50000]), $this->payslip(3, ['basic' => 90000]), $this->payslip(4, ['basic' => 90000])]),
        );

        $this->assertSame([3 => 'no_bank_account', 2 => 'changed', 1 => 'first', 4 => 'gone'], array_map(
            fn (array $findings) => $findings[0]['code'], array_column($found, 'findings', 'employee_id'),
        ));
    }
}
