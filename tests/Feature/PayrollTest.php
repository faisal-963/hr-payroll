<?php

namespace Tests\Feature;

use App\Models\Adjustment;
use App\Models\AdvanceInstalment;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\Payslip;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Test;

class PayrollTest extends HrTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->workedFebruary($this->manager, $this->worker, $this->helper, $this->stranger);
    }

    /** @return array<string, string> */
    private function lines(string $month = '2026-02'): array
    {
        $payslips = $this->as($this->hr)->getJson("/api/payrolls/{$month}")->assertOk()->json('data.payslips');

        return array_column(collect($payslips)->firstWhere('employee_id', $this->worker->id)['lines'], 'amount', 'code');
    }

    private function close(string $month = '2026-02')
    {
        return $this->as($this->hr)->postJson("/api/payrolls/{$month}/close");
    }

    #[Test]
    public function an_open_month_is_always_up_to_date(): void
    {
        $this->assertSame(['basic' => '900.00'], $this->lines());

        // Sunday 1: absent. Monday 2: 40 minutes late. Tuesday 3: unpaid leave. Friday 6: two approved hours. Plus a bonus.
        $this->worker->punches()->whereIn('punched_at', ['2026-02-01 09:00:00', '2026-02-01 17:00:00', '2026-02-02 09:00:00', '2026-02-03 09:00:00', '2026-02-03 17:00:00'])->delete();
        $this->punch($this->worker, '2026-02-02 09:40', '2026-02-06 09:00', '2026-02-06 11:00');
        $this->approved($this->worker, $this->leave('2026-02-03', '2026-02-03', 'unpaid'));
        $this->approved($this->worker, ['kind' => 'overtime', 'starts_on' => '2026-02-06', 'minutes' => 120]);
        $this->postJson('/api/adjustments', ['employee_id' => $this->worker->id, 'month' => '2026-02', 'kind' => 'bonus', 'amount' => '50', 'reason' => 'Target'])->assertCreated();

        $this->assertSame(
            ['basic' => '900.00', 'rest_overtime' => '15.00', 'bonus' => '50.00', 'absence' => '-30.00', 'unpaid_leave' => '-30.00', 'lateness' => '-2.50'],
            $this->lines(),
        );
        $this->assertSame([0, 0], [Payroll::count(), Payslip::count()]);
    }

    #[Test]
    public function closing_keeps_the_payslips_as_they_were(): void
    {
        $this->close()->assertOk()->assertJsonPath('data.status', 'closed')->assertJsonPath('data.can_reopen', true)
            ->assertJsonPath('data.totals.net', '3600.00')->assertJsonCount(4, 'data.payslips');

        $this->worker->update(['name' => 'New Name']);
        $this->worker->salaries()->update(['basic' => 1]);
        $this->assertSame(['basic' => '900.00'], $this->lines());
        $this->assertNotContains('New Name', array_column($this->getJson('/api/payrolls/2026-02')->json('data.payslips.*.profile'), 'name'));

        $this->getJson('/api/payrolls')->assertJsonPath('data.0', ['month' => '2026-03', 'status' => 'open', 'can_close' => false])
            ->assertJsonPath('data.1.net', '3600.00')->assertJsonPath('data.1.closed_by', $this->hr->name);
    }

    #[Test]
    public function the_check_before_closing_compares_with_the_month_before(): void
    {
        // The first month has nothing to compare with, but nobody here has a bank account.
        $check = $this->as($this->hr)->getJson('/api/payrolls/2026-02')->assertOk()->json('data.check');
        $this->assertNull($check['compared_with']);
        $this->assertSame([['code' => 'no_bank_account']], $check['people'][0]['findings']);
        Employee::query()->update(['bank_name' => 'Bank', 'bank_account' => '1']);
        $this->getJson('/api/payrolls/2026-02')->assertJsonPath('data.check.people', []);
        $this->close()->assertOk()->assertJsonPath('data.check', null);
        $this->getJson('/api/payrolls/2026-03')->assertJsonPath('data.check', null); // not over yet

        // March, with 22 working days: only the worker comes, on every day but two, and gets a bonus.
        Carbon::setTestNow('2026-04-01 12:00:00');
        foreach (range(3, 31) as $day) {
            $date = sprintf('2026-03-%02d', $day);
            if (Carbon::parse($date)->dayOfWeek <= 4) {
                $this->punch($this->worker, "{$date} 09:00", "{$date} 17:00");
            }
        }
        $this->as($this->hr)->postJson('/api/adjustments', ['employee_id' => $this->worker->id, 'month' => '2026-03', 'kind' => 'bonus', 'amount' => '240', 'reason' => 'Target'])->assertCreated();
        $this->stranger->update(['left_on' => '2026-02-28']);

        $check = $this->getJson('/api/payrolls/2026-03')->assertOk()->json('data.check');
        $people = array_column($check['people'], 'findings', 'employee_id');
        $this->assertSame('2026-02', $check['compared_with']);
        // 900 + 240 − 2 days of 30 = 1080, so +180, which is 20%.
        $this->assertEquals([[
            'code' => 'changed', 'difference' => '180.00', 'percent' => 20,
            'reasons' => [['code' => 'bonus', 'difference' => '240.00'], ['code' => 'absence', 'difference' => '-60.00']],
        ]], $people[$this->worker->id]);
        $this->assertSame(['never_present', 'changed'], array_column($people[$this->helper->id], 'code'));
        $this->assertSame([['code' => 'gone']], $people[$this->stranger->id]);
        $this->assertSame($this->stranger->id, end($check['people'])['employee_id']); // the most urgent first
    }

    #[Test]
    public function months_are_closed_in_order_and_only_when_they_are_over(): void
    {
        $this->close('2026-03')->assertConflict();
        $this->close()->assertOk();
        $this->close()->assertConflict();
        $this->close('2026-03')->assertConflict(); // not over yet
        $this->getJson('/api/payrolls/2026-04')->assertNotFound();
        $this->getJson('/api/payrolls/2026-01')->assertNotFound();
        $this->getJson('/api/payrolls/2026-13')->assertNotFound();
    }

    #[Test]
    public function what_a_closed_month_was_calculated_from_cannot_change(): void
    {
        $adjustment = $this->as($this->hr)->postJson('/api/adjustments', ['employee_id' => $this->worker->id, 'month' => '2026-02', 'kind' => 'bonus', 'amount' => '5', 'reason' => 'x'])->json('data.id');
        $pending = $this->as($this->worker)->postJson('/api/requests', $this->leave('2026-02-10', '2026-02-10'))->assertCreated()->json('data.id');
        $approved = $this->approved($this->worker, ['kind' => 'overtime', 'starts_on' => '2026-02-09', 'minutes' => 60]);
        $this->close()->assertOk();

        $id = $this->worker->id;
        $this->postJson('/api/punches', ['employee_id' => $id, 'punched_at' => '2026-02-10T18:00'])->assertConflict();
        $this->deleteJson('/api/punches/'.$this->worker->punches()->value('id'))->assertConflict();
        $this->postJson('/api/holidays', ['date' => '2026-02-10', 'name' => 'x'])->assertConflict();
        $this->postJson('/api/shift-assignments', ['shift_id' => $this->worker->shift_id, 'employee_ids' => [$id], 'starts_on' => '2026-02-28', 'ends_on' => '2026-03-05'])->assertConflict();
        $this->postJson('/api/adjustments', ['employee_id' => $id, 'month' => '2026-02', 'kind' => 'bonus', 'amount' => '5', 'reason' => 'x'])->assertConflict();
        $this->putJson("/api/adjustments/{$adjustment}", ['employee_id' => $id, 'month' => '2026-03', 'kind' => 'bonus', 'amount' => '5', 'reason' => 'x'])->assertConflict();
        $this->deleteJson("/api/adjustments/{$adjustment}")->assertConflict();
        $this->putJson("/api/employees/{$id}/salary", ['from_month' => '2026-02', 'basic' => '1', 'allowances' => '0'])->assertConflict();
        $this->postJson("/api/requests/{$pending}/approve")->assertConflict();
        $this->postJson("/api/requests/{$pending}/reject")->assertOk(); // changes nothing in the month
        $this->postJson("/api/requests/{$approved}/cancel")->assertConflict();
        $this->postJson('/api/requests', ['employee_id' => $id] + $this->leave('2026-02-11', '2026-02-11'))->assertConflict();

        $file = UploadedFile::fake()->createWithContent('a.txt', "11\t2026-02-10 18:00:00\n11\t2026-03-10 18:00:00\n");
        $this->post('/api/punch-imports/preview', ['file' => $file])->assertJsonPath('data.closed', 1)->assertJsonPath('data.added', 1);

        // A changed shift counts from now on. Closed payslips are stored, so they do not notice.
        $this->putJson("/api/shifts/{$this->worker->shift_id}", ['name' => 'Morning', 'starts_at' => '08:00', 'ends_at' => '16:00', 'break_minutes' => 0, 'grace_minutes' => 0, 'work_days' => [0, 1], 'is_flexible' => false])->assertOk();
        $this->assertSame(90500, Payslip::where('employee_id', $id)->value('net'));
    }

    #[Test]
    public function an_advance_is_held_back_month_by_month(): void
    {
        Carbon::setTestNow('2026-02-10 12:00:00');
        $id = $this->approved($this->worker, ['kind' => 'advance', 'amount' => '300', 'instalments' => 2, 'first_month' => '2026-02']);
        Carbon::setTestNow('2026-03-18 12:00:00');
        $this->assertSame('-150.00', $this->lines()['advance']);
        $this->assertSame('-300.00', $this->lines('2026-03')['advance']); // February is not closed, so both are still open

        $this->close()->assertOk();
        $this->assertSame('-150.00', $this->lines('2026-03')['advance']);
        $this->getJson("/api/employees/{$this->worker->id}")->assertJsonPath('meta.owed', '150.00');
        $this->postJson("/api/requests/{$id}/cancel")->assertConflict();

        $this->postJson('/api/payrolls/2026-02/reopen')->assertOk()->assertJsonPath('data.status', 'open');
        $this->assertSame(2, AdvanceInstalment::whereNull('payslip_id')->count());
    }

    #[Test]
    public function a_salary_below_zero_stops_the_closing(): void
    {
        Adjustment::create(['employee_id' => $this->worker->id, 'month' => '2026-02', 'kind' => 'deduction', 'amount' => 95000, 'reason' => 'Damage']);

        $this->close()->assertConflict()->assertJsonPath('message', __('messages.payroll.negative', ['name' => $this->worker->name]));
        $this->assertSame([0, 0], [Payroll::count(), Payslip::count()]);
    }

    #[Test]
    public function somebody_who_left_during_the_month_is_still_paid(): void
    {
        $this->worker->update(['left_on' => '2026-02-14']);

        $this->assertSame(['basic' => '450.00'], $this->lines()); // 14 of 28 days
        $this->getJson('/api/payrolls/2026-03')->assertJsonCount(3, 'data.payslips');
    }

    #[Test]
    public function a_closed_month_can_be_marked_as_paid(): void
    {
        $this->as($this->hr)->putJson('/api/payrolls/2026-02/paid', ['paid_on' => '2026-03-02'])->assertNotFound(); // still open
        $this->postJson('/api/payrolls/2026-02/close')->assertOk()->assertJsonPath('data.status', 'closed');

        $this->putJson('/api/payrolls/2026-02/paid', ['paid_on' => '2026-03-19'])->assertUnprocessable(); // tomorrow
        $this->putJson('/api/payrolls/2026-02/paid', ['paid_on' => '2026-03-02'])->assertOk()->assertJsonPath('data.status', 'paid')->assertJsonPath('data.can_reopen', false);
        $this->postJson('/api/payrolls/2026-02/reopen')->assertConflict();
        $this->putJson('/api/payrolls/2026-02/paid', ['paid_on' => null])->assertOk()->assertJsonPath('data.status', 'closed');
        $this->postJson('/api/payrolls/2026-02/reopen')->assertOk();
    }

    #[Test]
    public function working_time_as_a_bonus_is_priced_by_the_salary(): void
    {
        $data = ['employee_id' => $this->worker->id, 'month' => '2026-02', 'kind' => 'bonus', 'reason' => 'Stocktaking'];
        $this->as($this->hr)->postJson('/api/adjustments', $data)->assertUnprocessable();
        $this->postJson('/api/adjustments', $data + ['amount' => '5', 'minutes' => 60])->assertUnprocessable();
        $this->postJson('/api/adjustments', $data + ['minutes' => 240])->assertCreated()->assertJsonPath('data.amount', null);

        $payslip = collect($this->getJson('/api/payrolls/2026-02')->json('data.payslips'))->firstWhere('employee_id', $this->worker->id);
        $this->assertSame('15.00', collect($payslip['lines'])->firstWhere('code', 'bonus')['amount']); // half a day of 30.00
    }

    #[Test]
    public function the_export_is_safe_to_open_in_excel(): void
    {
        $this->worker->update(['name' => '=1+1', 'bank_name' => 'Demo Bank', 'bank_account' => '0012']);
        $csv = $this->as($this->hr)->get('/api/payrolls/2026-02/export')->assertOk()->assertDownload('payroll-2026-02.csv')->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("11,'=1+1,Production,Technician,\"Demo Bank\",0012,900.00,0.00,900.00", $csv);
    }
}
