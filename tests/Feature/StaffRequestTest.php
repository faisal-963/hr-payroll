<?php

namespace Tests\Feature;

use App\Models\AdvanceInstalment;
use App\Models\StaffRequest;
use PHPUnit\Framework\Attributes\Test;

/** Leave, permission, overtime and advances: who asks, who decides, and what happens then. */
class StaffRequestTest extends HrTestCase
{
    #[Test]
    public function a_manager_decides_for_the_people_below_and_never_for_themselves(): void
    {
        $id = $this->as($this->helper)->postJson('/api/requests', $this->leave('2026-03-22', '2026-03-23'))->assertCreated()
            ->assertJsonPath('data.status', 'pending')->assertJsonPath('data.days', 2)
            ->assertJsonPath('data.can', ['decide' => false, 'cancel' => true])->json('data.id');

        $this->postJson("/api/requests/{$id}/approve")->assertForbidden();
        $this->as($this->stranger)->postJson("/api/requests/{$id}/approve")->assertForbidden();
        $this->getJson('/api/requests')->assertJsonCount(0, 'data');

        $this->as($this->manager)->getJson('/api/requests/count')->assertJsonPath('data.awaiting', 1);
        $this->getJson('/api/requests?awaiting=1')->assertJsonCount(1, 'data')->assertJsonPath('data.0.can.decide', true);
        $this->postJson("/api/requests/{$id}/approve", ['note' => 'Enjoy'])->assertOk()->assertJsonPath('data.decision_note', 'Enjoy');
        $this->postJson("/api/requests/{$id}/reject")->assertConflict(); // decided once
        $this->getJson('/api/requests/count')->assertJsonPath('data.awaiting', 0);

        $own = $this->postJson('/api/requests', $this->leave('2026-03-22', '2026-03-22'))->assertCreated()->json('data.id');
        $this->postJson("/api/requests/{$own}/approve")->assertForbidden();
        $this->as($this->worker)->postJson("/api/requests/{$own}/approve")->assertForbidden(); // not upwards either
    }

    #[Test]
    public function hr_does_not_decide_on_their_own_request(): void
    {
        $this->hr->employee()->save($this->person('950', attributes: ['user_id' => null]));

        $own = $this->as($this->hr)->postJson('/api/requests', $this->leave('2026-03-22', '2026-03-22'))->assertCreated()->json('data.id');
        $this->postJson("/api/requests/{$own}/approve")->assertForbidden();
        $this->getJson('/api/requests/count')->assertJsonPath('data.awaiting', 0);
    }

    #[Test]
    public function only_hr_asks_for_somebody_else(): void
    {
        $data = ['employee_id' => $this->helper->id] + $this->leave('2026-03-22', '2026-03-22');

        $this->as($this->manager)->postJson('/api/requests', $data)->assertForbidden();
        $this->as($this->hr)->postJson('/api/requests', $data)->assertCreated()->assertJsonPath('data.employee.id', $this->helper->id);
        $this->postJson('/api/requests', $this->leave('2026-03-22', '2026-03-22'))->assertStatus(422); // HR here is not an employee
    }

    #[Test]
    public function leave_counts_working_days_and_shows_in_the_attendance(): void
    {
        $this->as($this->hr)->postJson('/api/holidays', ['date' => '2026-03-16', 'name' => 'Holiday'])->assertCreated();
        // Thu 12 to Tue 17: without Friday, Saturday and the holiday on Monday.
        $this->approved($this->worker, $this->leave('2026-03-12', '2026-03-17'));

        $this->assertSame(3, StaffRequest::first()->days);
        $states = array_map(fn (string $day) => $this->dayOf($this->worker, "2026-03-{$day}")['status'], ['12', '13', '15', '16', '17']);
        $this->assertSame(['leave', 'rest', 'leave', 'holiday', 'leave'], $states);
        $this->getJson("/api/employees/{$this->worker->id}")->assertJsonPath('meta.balance', ['year' => 2026, 'entitled' => 21, 'used' => 3, 'pending' => 0, 'left' => 18]);
    }

    #[Test]
    public function a_holiday_announced_later_gives_the_day_back(): void
    {
        $this->approved($this->worker, $this->leave('2026-03-22', '2026-03-26'));
        $this->as($this->hr)->postJson('/api/holidays', ['date' => '2026-03-24', 'name' => 'Holiday'])->assertCreated();

        $this->assertSame(4, StaffRequest::first()->days);
        $this->getJson("/api/employees/{$this->worker->id}")->assertJsonPath('meta.balance.left', 17);

        // So does a shift with fewer working days.
        $shift = $this->worker->shift->only(['name', 'starts_at', 'ends_at', 'break_minutes', 'grace_minutes']);
        $this->putJson("/api/shifts/{$this->worker->shift_id}", ['work_days' => [0, 1]] + $shift)->assertOk();
        $this->assertSame(2, StaffRequest::first()->days);
    }

    #[Test]
    public function leave_that_makes_no_sense_is_refused(): void
    {
        $this->approved($this->worker, $this->leave('2026-03-22', '2026-03-23'));
        $this->as($this->worker);

        foreach ([
            'starts_on' => $this->leave('2026-03-23', '2026-03-24'), // overlaps
            'ends_on' => $this->leave('2026-03-20', '2026-03-21'), // Friday and Saturday
        ] as $field => $data) {
            $this->postJson('/api/requests', $data)->assertUnprocessable()->assertJsonValidationErrorFor($field);
        }
        $this->postJson('/api/requests', $this->leave('2026-04-01', '2026-05-15'))->assertUnprocessable()->assertJsonValidationErrorFor('ends_on'); // more than is left
        $this->postJson('/api/requests', $this->leave('2026-12-30', '2027-01-03'))->assertUnprocessable()->assertJsonValidationErrorFor('ends_on'); // two years
        $this->postJson('/api/requests', $this->leave('2026-04-01', '2026-05-15', 'unpaid'))->assertCreated(); // needs no balance
        $this->postJson('/api/requests', $this->leave('2026-06-01', '2062-06-02', 'sick'))->assertUnprocessable();
    }

    #[Test]
    public function waiting_requests_already_reserve_the_balance_and_new_people_get_a_share(): void
    {
        $this->worker->update(['hired_on' => '2026-01-10', 'annual_leave_days' => 12]);
        $this->helper->update(['hired_on' => '2026-10-05', 'annual_leave_days' => 12]);

        $this->as($this->worker)->postJson('/api/requests', $this->leave('2026-04-05', '2026-04-16'))->assertCreated()->assertJsonPath('data.days', 10);
        $this->postJson('/api/requests', $this->leave('2026-05-03', '2026-05-05'))->assertUnprocessable();
        $this->postJson('/api/requests', $this->leave('2026-05-03', '2026-05-04'))->assertCreated();
        $this->as($this->hr)->getJson("/api/employees/{$this->helper->id}")->assertJsonPath('meta.balance.entitled', 3); // October to December
    }

    #[Test]
    public function a_permission_covers_being_late(): void
    {
        $this->punch($this->worker, '2026-03-16 10:20', '2026-03-16 17:00');
        $this->assertSame(80, $this->dayOf($this->worker, '2026-03-16')['late']);

        $this->approved($this->worker, ['kind' => 'permission', 'starts_on' => '2026-03-16', 'from_time' => '09:00', 'to_time' => '10:15']);

        $this->assertSame(0, $this->dayOf($this->worker, '2026-03-16')['late']); // five minutes are left, within the grace time
        $this->as($this->worker)->postJson('/api/requests', ['kind' => 'permission', 'starts_on' => '2026-03-16', 'from_time' => '09:00', 'to_time' => '17:00'])
            ->assertUnprocessable()->assertJsonValidationErrorFor('to_time');
    }

    #[Test]
    public function overtime_is_paid_as_far_as_it_was_approved(): void
    {
        $this->punch($this->worker, '2026-03-16 09:00', '2026-03-16 19:00');
        $this->assertSame([120, 0], [$this->dayOf($this->worker, '2026-03-16')['extra'], $this->dayOf($this->worker, '2026-03-16')['overtime']]);

        $this->approved($this->worker, ['kind' => 'overtime', 'starts_on' => '2026-03-16', 'minutes' => 90]);

        $this->assertSame(90, $this->dayOf($this->worker, '2026-03-16')['overtime']);
    }

    #[Test]
    public function an_advance_is_decided_by_hr_and_paid_back_in_instalments(): void
    {
        $advance = ['kind' => 'advance', 'amount' => '1000', 'instalments' => 3, 'first_month' => '2026-03'];
        $id = $this->as($this->worker)->postJson('/api/requests', $advance)->assertCreated()->json('data.id');

        $this->as($this->manager)->postJson("/api/requests/{$id}/approve")->assertForbidden();
        $this->getJson('/api/requests/count')->assertJsonPath('data.awaiting', 0);
        $this->as($this->hr)->postJson("/api/requests/{$id}/approve")->assertOk()->assertJsonPath('data.schedule', [
            ['month' => '2026-03', 'amount' => '333.34', 'paid' => false],
            ['month' => '2026-04', 'amount' => '333.33', 'paid' => false],
            ['month' => '2026-05', 'amount' => '333.33', 'paid' => false],
        ]);

        // At most two basic salaries, including what is still owed.
        $this->as($this->worker)->postJson('/api/requests', ['amount' => '800.01'] + $advance)->assertUnprocessable()->assertJsonValidationErrorFor('amount');
        $this->postJson('/api/requests', ['amount' => '800'] + $advance)->assertCreated();

        $this->as($this->hr)->postJson("/api/requests/{$id}/cancel")->assertOk();
        $this->assertSame(0, AdvanceInstalment::count());
    }

    #[Test]
    public function people_take_back_what_is_still_waiting_and_hr_can_undo_more(): void
    {
        $waiting = $this->as($this->worker)->postJson('/api/requests', $this->leave('2026-03-22', '2026-03-22'))->json('data.id');
        $this->as($this->manager)->postJson("/api/requests/{$waiting}/cancel")->assertForbidden();
        $this->as($this->worker)->postJson("/api/requests/{$waiting}/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');

        $approved = $this->approved($this->worker, $this->leave('2026-03-22', '2026-03-22'));
        $this->as($this->worker)->postJson("/api/requests/{$approved}/cancel")->assertForbidden();
        $this->as($this->hr)->postJson("/api/requests/{$approved}/cancel")->assertOk();
        $this->postJson("/api/requests/{$approved}/cancel")->assertConflict();
    }
}
