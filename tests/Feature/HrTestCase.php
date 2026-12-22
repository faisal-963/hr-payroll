<?php

namespace Tests\Feature;

use App\Models\DocumentType;
use App\Models\Employee;
use App\Models\Punch;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * A small company at noon on Wednesday 18 March 2026. The month started on a Sunday; work is Sunday to Thursday, 09:00–17:00.
 *
 *   hr       (an account without an employee)
 *   manager  ← worker ← helper
 *   stranger (reports to nobody)
 *
 * Everybody earns 900.00: 30.00 a day, 6.25 cents a minute.
 */
abstract class HrTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $hr;

    protected Employee $manager;

    protected Employee $worker;

    protected Employee $helper;

    protected Employee $stranger;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-03-18 12:00:00');
        app(Settings::class)->save(['first_month' => '2026-02']);

        $this->hr = User::factory()->hr()->create();
        $this->manager = $this->person('10');
        $this->worker = $this->person('11', $this->manager);
        $this->helper = $this->person('12', $this->worker);
        $this->stranger = $this->person('13');
    }

    protected function person(string $code, ?Employee $manager = null, array $attributes = []): Employee
    {
        return Employee::factory()->earning(900)->create($attributes + [
            'code' => $code, 'manager_id' => $manager?->id, 'user_id' => User::factory()->create()->id,
        ])->fresh();
    }

    /** Signs in: HR, or the account of an employee. */
    protected function as(User|Employee $who): static
    {
        // A fresh copy, as in a real request: the user remembers who is below them.
        Sanctum::actingAs(User::findOrFail($who instanceof Employee ? $who->user_id : $who->id));

        return $this;
    }

    /** @param list<string> $times "2026-03-17 09:00" */
    protected function punch(Employee $employee, string ...$times): void
    {
        foreach ($times as $time) {
            Punch::create(['employee_id' => $employee->id, 'punched_at' => $time.':00']);
        }
    }

    /** On time every working day of February, so only what a test adds shows up in the payroll. */
    protected function workedFebruary(Employee ...$people): void
    {
        foreach ($people as $person) {
            for ($day = Carbon::parse('2026-02-01'); $day->month === 2; $day = $day->copy()->addDay()) {
                if ($day->dayOfWeek <= 4) {
                    $this->punch($person, $day->format('Y-m-d').' 09:00', $day->format('Y-m-d').' 17:00');
                }
            }
        }
    }

    /** One person's day, as the API shows it. */
    protected function dayOf(Employee $employee, string $day): array
    {
        $days = $this->as($this->hr)->getJson("/api/employees/{$employee->id}/attendance?month=".substr($day, 0, 7))->assertOk()->json('data.days');

        return collect($days)->firstWhere('date', $day);
    }

    protected function leave(string $from, string $to, string $type = 'annual'): array
    {
        return ['kind' => 'leave', 'leave_type' => $type, 'starts_on' => $from, 'ends_on' => $to];
    }

    protected function documentType(string $name = 'Passport', bool $required = false): int
    {
        return DocumentType::create(['name' => $name, 'is_required' => $required])->id;
    }

    /** Sent by the person and approved by HR. */
    protected function approved(Employee $employee, array $data): int
    {
        $id = $this->as($employee)->postJson('/api/requests', $data)->assertCreated()->json('data.id');
        $this->as($this->hr)->postJson("/api/requests/{$id}/approve")->assertOk()->assertJsonPath('data.status', 'approved');

        return $id;
    }
}
