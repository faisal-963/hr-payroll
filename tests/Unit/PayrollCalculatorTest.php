<?php

namespace Tests\Unit;

use App\Services\Payroll\PayrollCalculator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/** 900.00 a month: 30.00 a day, and with an 8-hour shift 0.0625 a minute. The month has 30 days. */
class PayrollCalculatorTest extends TestCase
{
    private const RULES = ['days_per_month' => 30, 'overtime_rate' => 150, 'rest_overtime_rate' => 200, 'insurance_percent' => 700];

    private function payslip(array $attendance = [], int $basic = 90000, int $allowances = 0, array $bonuses = [], array $penalties = [], int $advance = 0, array $rules = []): array
    {
        $attendance += [
            'employed_days' => 30, 'absent' => 0, 'unpaid_leave' => 0, 'charged_minutes' => 0, 'unpaid_minutes' => 0,
            'overtime_minutes' => 0, 'rest_overtime_minutes' => 0,
        ];

        return (new PayrollCalculator)->calculate($basic, $allowances, 30, 480, $attendance, $bonuses, $penalties, $advance, $rules + self::RULES);
    }

    /** @return array<string, int> */
    private function amounts(array $payslip): array
    {
        return array_column($payslip['lines'], 'amount', 'code');
    }

    #[Test]
    public function a_month_without_events_is_salary_minus_insurance(): void
    {
        $payslip = $this->payslip(allowances: 10000);

        $this->assertSame(['basic' => 90000, 'allowances' => 10000, 'insurance' => -6300], $this->amounts($payslip));
        $this->assertSame([100000, 6300, 93700], [$payslip['gross'], $payslip['deductions'], $payslip['net']]);
    }

    #[Test]
    public function every_kind_of_line(): void
    {
        $payslip = $this->payslip(
            ['absent' => 1, 'unpaid_leave' => 2, 'charged_minutes' => 32, 'unpaid_minutes' => 60, 'overtime_minutes' => 120, 'rest_overtime_minutes' => 60],
            bonuses: [['amount' => 5000, 'reason' => 'Target']], penalties: [['amount' => 1500, 'reason' => 'Tool lost']], advance: 10000,
        );

        $this->assertSame([
            'basic' => 90000,
            'overtime' => 1125, // 120 × 6.25 cents × 1.5
            'rest_overtime' => 750, // 60 × 6.25 × 2
            'bonus' => 5000,
            'absence' => -3000,
            'unpaid_leave' => -6000,
            'lateness' => -200, // 32 × 6.25
            'unpaid_permission' => -375, // 60 × 6.25
            'deduction' => -1500,
            'insurance' => -6300,
            'advance' => -10000,
        ], $this->amounts($payslip));
        $this->assertSame(array_sum(array_column($payslip['lines'], 'amount')), $payslip['net']);
        $this->assertSame('Target', $payslip['lines'][3]['note']);
    }

    #[Test]
    public function somebody_who_joined_in_the_middle_gets_their_share_of_the_days(): void
    {
        $payslip = $this->payslip(['employed_days' => 10], allowances: 10000);

        $this->assertSame(['basic' => 30000, 'allowances' => 3333, 'insurance' => -2100], $this->amounts($payslip));
        $this->assertSame(10, $payslip['lines'][0]['quantity']);
    }

    #[Test]
    public function lines_are_rounded_to_the_nearest_cent_and_always_add_up(): void
    {
        $payslip = $this->payslip(['charged_minutes' => 7, 'overtime_minutes' => 13], basic: 100001);

        $this->assertSame(-49, $this->amounts($payslip)['lateness']); // 48.6
        $this->assertSame(135, $this->amounts($payslip)['overtime']); // 135.4
        $this->assertSame($payslip['gross'] - $payslip['deductions'], array_sum(array_column($payslip['lines'], 'amount')));
    }

    #[Test]
    public function a_bonus_or_deduction_can_be_working_time(): void
    {
        $time = fn (int $minutes) => [['amount' => null, 'minutes' => $minutes, 'reason' => 'x']];
        $payslip = $this->payslip(bonuses: $time(480), penalties: $time(120));

        $this->assertSame([3000, -750], [$this->amounts($payslip)['bonus'], $this->amounts($payslip)['deduction']]); // a day, and two hours
        $this->assertSame([480, 'minutes'], [$payslip['lines'][1]['quantity'], $payslip['lines'][1]['unit']]);
    }

    #[Test]
    public function deductions_can_exceed_the_salary_and_that_is_visible(): void
    {
        $this->assertSame(-16300, $this->payslip(penalties: [['amount' => 100000, 'reason' => 'x']])['net']);
        $this->assertSame([['basic', 0]], array_map(fn (array $line) => [$line['code'], $line['amount']], $this->payslip(basic: 0)['lines']));
    }
}
