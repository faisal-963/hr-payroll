<?php

namespace Tests\Feature;

use App\Models\Adjustment;
use App\Models\Department;
use App\Models\Position;
use PHPUnit\Framework\Attributes\Test;

/** Lateness and absence, what the salaries cost, and who came and went. Today is Wednesday 18 March 2026. */
class CompanyReportsTest extends HrTestCase
{
    #[Test]
    public function punctuality_counts_late_and_absent_days(): void
    {
        $this->workedFebruary($this->manager, $this->worker, $this->helper, $this->stranger);
        $this->worker->punches()->whereDate('punched_at', '2026-02-03')->delete(); // a Tuesday
        $this->worker->punches()->where('punched_at', '2026-02-02 09:00:00')->update(['punched_at' => '2026-02-02 09:25:00']); // a Monday
        $this->helper->punches()->where('punched_at', '2026-02-09 09:00:00')->update(['punched_at' => '2026-02-09 09:05:00']); // within the grace time

        $report = $this->as($this->hr)->getJson('/api/reports/punctuality?month=2026-02')->assertOk()->assertJsonCount(4, 'data.people')->json('data');

        $this->assertSame([
            'employee' => ['id' => $this->worker->id, 'name' => $this->worker->name], 'department' => 'Production',
            'expected_days' => 20, 'late_days' => 1, 'late_minutes' => 25, 'early_minutes' => 0, 'absent_days' => 1,
        ], $report['people'][0]);
        $this->assertSame(0, $report['people'][1]['late_days']);
        $this->assertSame(['weekday' => 1, 'late' => 1, 'absent' => 0], $report['weekdays'][1]);
        $this->assertSame(['weekday' => 2, 'late' => 0, 'absent' => 1], $report['weekdays'][2]);
    }

    #[Test]
    public function a_manager_sees_the_punctuality_of_their_own_people(): void
    {
        $people = $this->as($this->worker)->getJson('/api/reports/punctuality?month=2026-02')->assertOk()->json('data.people');

        $this->assertEqualsCanonicalizing([$this->worker->id, $this->helper->id], array_column(array_column($people, 'employee'), 'id'));
    }

    #[Test]
    public function payroll_cost_is_grouped_by_department_and_includes_what_was_held_back(): void
    {
        $sales = Position::create(['department_id' => Department::create(['name' => 'Sales'])->id, 'title' => 'Seller', 'headcount' => 1]);
        $this->stranger->update(['position_id' => $sales->id]);
        $this->workedFebruary($this->manager, $this->worker, $this->helper, $this->stranger);
        Adjustment::create(['employee_id' => $this->stranger->id, 'month' => '2026-02', 'kind' => 'bonus', 'amount' => 5000, 'reason' => 'Target']);
        // Held back from the salary, but the company has paid it all the same.
        $this->approved($this->stranger, ['kind' => 'advance', 'amount' => 100, 'instalments' => 1, 'first_month' => '2026-03', 'reason' => 'Car']);

        $february = $this->getJson('/api/reports/payroll-cost?month=2026-02')->assertOk()->json('data');
        $this->assertSame([['month' => '2026-02', 'people' => 4, 'cost' => '3650.00']], $february['months']); // payroll starts in February
        $this->assertSame(['name' => 'Production', 'people' => 3, 'overtime' => '0.00', 'bonus' => '0.00', 'cost' => '2700.00', 'before' => null], $february['departments'][0]);
        $this->assertSame(['name' => 'Sales', 'people' => 1, 'overtime' => '0.00', 'bonus' => '50.00', 'cost' => '950.00', 'before' => null], $february['departments'][1]);

        // Closing the month changes nothing, and the next month is compared with it.
        $this->postJson('/api/payrolls/2026-02/close')->assertOk();
        $this->assertSame($february, $this->getJson('/api/reports/payroll-cost?month=2026-02')->json('data'));
        $march = collect($this->getJson('/api/reports/payroll-cost?month=2026-03')->json('data.departments'))->keyBy('name');
        $this->assertSame('950.00', $march['Sales']['before']);
        // 900.00 less the absent days so far; the 100.00 held back for the advance is not a saving.
        $absent = $this->as($this->hr)->getJson("/api/employees/{$this->stranger->id}/attendance?month=2026-03")->json('data.totals.absent');
        $this->assertSame(number_format(900 - 30 * $absent, 2, '.', ''), $march['Sales']['cost']);

        $this->as($this->manager)->getJson('/api/reports/payroll-cost')->assertForbidden();
    }

    #[Test]
    public function headcount_follows_who_joined_and_who_left(): void
    {
        $this->helper->update(['hired_on' => '2025-06-15']);
        $this->stranger->update(['left_on' => '2026-01-31']);
        $this->worker->update(['left_on' => '2026-03-25']); // still here today

        $report = $this->as($this->hr)->getJson('/api/reports/headcount')->assertOk()->assertJsonCount(12, 'data.months')->json('data');
        $months = collect($report['months'])->keyBy('month');

        $this->assertSame('2025-04', $report['months'][0]['month']);
        $this->assertSame(['month' => '2025-05', 'joined' => 0, 'left' => 0, 'people' => 3], $months['2025-05']);
        $this->assertSame(['month' => '2025-06', 'joined' => 1, 'left' => 0, 'people' => 4], $months['2025-06']);
        $this->assertSame(['month' => '2026-01', 'joined' => 0, 'left' => 1, 'people' => 3], $months['2026-01']);
        $this->assertSame(3, $months['2026-03']['people']);

        // 2 × 3 people, 7 × 4, 3 × 3: on average 3.58, and one of them left.
        $this->assertSame(['joined' => 1, 'left' => 1, 'turnover' => 27.9], $report['totals']);
        $this->assertSame(['left', 'joined'], array_column($report['moves'], 'kind'));
        $this->assertSame(['name' => 'Production', 'people' => 3, 'joined' => 1, 'left' => 1], array_slice($report['departments'][0], 0, 4));
        $this->as($this->manager)->getJson('/api/reports/headcount')->assertForbidden();
    }
}
