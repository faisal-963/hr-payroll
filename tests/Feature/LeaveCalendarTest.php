<?php

namespace Tests\Feature;

use App\Models\Holiday;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\Test;

/** Who is away in a month. */
class LeaveCalendarTest extends HrTestCase
{
    #[Test]
    public function it_shows_approved_and_waiting_leave_that_touches_the_month(): void
    {
        $this->approved($this->worker, $this->leave('2026-03-30', '2026-04-02'));
        $this->as($this->helper)->postJson('/api/requests', $this->leave('2026-04-06', '2026-04-07'))->assertCreated();
        $this->approved($this->stranger, $this->leave('2026-05-04', '2026-05-05'));
        Holiday::create(['date' => '2026-04-17', 'name' => 'Independence Day']);

        $response = $this->as($this->hr)->getJson('/api/reports/leave-calendar?month=2026-04')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.holidays.0.date', '2026-04-17');

        $rows = collect($response->json('data'))->keyBy('employee.id');
        $this->assertSame(
            ['type' => 'annual', 'status' => 'approved', 'starts_on' => '2026-03-30', 'ends_on' => '2026-04-02'],
            Arr::except($rows[$this->worker->id]['leaves'][0], 'id'),
        );
        $this->assertSame('pending', $rows[$this->helper->id]['leaves'][0]['status']);
    }

    #[Test]
    public function rejected_leave_and_other_requests_are_not_in_it(): void
    {
        $id = $this->as($this->worker)->postJson('/api/requests', $this->leave('2026-04-06', '2026-04-07'))->json('data.id');
        $this->as($this->hr)->postJson("/api/requests/{$id}/reject")->assertOk();
        $this->approved($this->worker, ['kind' => 'overtime', 'starts_on' => '2026-04-08', 'minutes' => 60]);

        $this->getJson('/api/reports/leave-calendar?month=2026-04')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/reports/leave-calendar?month=april')->assertUnprocessable();
    }

    #[Test]
    public function a_manager_sees_only_their_own_people(): void
    {
        $this->approved($this->worker, $this->leave('2026-04-06', '2026-04-07'));
        $this->approved($this->stranger, $this->leave('2026-04-06', '2026-04-07'));

        $this->as($this->manager)->getJson('/api/reports/leave-calendar?month=2026-04')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.employee.id', $this->worker->id);
    }
}
