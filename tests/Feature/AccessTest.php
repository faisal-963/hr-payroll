<?php

namespace Tests\Feature;

use App\Models\Payroll;
use App\Models\Shift;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;

/** Who may see and do what: HR everything, a manager the people below them, everybody else only themselves. */
class AccessTest extends HrTestCase
{
    #[Test]
    public function everything_that_is_not_for_everybody_is_for_hr(): void
    {
        $everybody = [
            'api/careers', 'api/careers/{vacancy}', 'api/login', 'api/me', 'api/logout', 'api/dashboard', 'api/employees', 'api/employees/{employee}', 'api/employees/{employee}/attendance',
            'api/attendance', 'api/holidays', 'api/requests', 'api/requests/count', 'api/requests/{staffRequest}/approve',
            'api/requests/{staffRequest}/reject', 'api/requests/{staffRequest}/cancel', 'api/payslips', 'api/payslips/{payslip}', 'api/payslips/{payslip}/pdf',
            'api/policies', 'api/reports/leave', 'api/reports/leave-calendar', 'api/reports/punctuality', 'api/documents/{document}/file',
        ];
        $forHr = collect(Route::getRoutes()->getRoutes())->filter(fn (RoutingRoute $route) => str_starts_with($route->uri(), 'api/')
            && ! (in_array($route->uri(), $everybody, true) && ($route->methods()[0] === 'GET' || ! str_starts_with($route->uri(), 'api/employees') && ! in_array($route->uri(), ['api/holidays', 'api/policies'], true))));
        $this->assertGreaterThan(40, $forHr->count());

        foreach ($forHr as $route) {
            $this->assertContains('can:hr', $route->gatherMiddleware(), $route->uri());
        }
        $this->as($this->manager)->getJson('/api/settings')->assertForbidden();
        $this->getJson('/api/payrolls')->assertForbidden();
        $this->postJson('/api/employees', [])->assertForbidden();
    }

    #[Test]
    public function people_see_themselves_and_everybody_below_them(): void
    {
        $visible = fn ($who) => collect($this->as($who)->getJson('/api/employees')->assertOk()->json('data'))->pluck('code')->sort()->values()->all();

        $this->assertSame(['10', '11', '12', '13'], $visible($this->hr));
        $this->assertSame(['10', '11', '12'], $visible($this->manager)); // also the report of a report
        $this->assertSame(['11', '12'], $visible($this->worker));
        $this->assertSame(['13'], $visible($this->stranger));

        $this->as($this->worker)->getJson("/api/employees/{$this->manager->id}")->assertForbidden();
        $this->getJson("/api/employees/{$this->manager->id}/attendance")->assertForbidden();
        $this->getJson("/api/employees/{$this->helper->id}/attendance")->assertOk();
        $this->assertSame(['11', '12'], collect($this->getJson('/api/attendance')->json('data'))->pluck('code')->sort()->values()->all());
    }

    #[Test]
    public function a_manager_does_not_see_salaries_documents_or_notes(): void
    {
        $this->worker->documents()->create(['document_type_id' => $this->documentType(), 'number' => 'N1']);
        $this->worker->update(['bank_account' => 'B1']);
        $url = "/api/employees/{$this->worker->id}";

        $this->as($this->manager)->getJson($url)->assertOk()
            ->assertJsonMissingPath('data.salary')->assertJsonMissingPath('data.documents')->assertJsonMissingPath('data.notes')
            ->assertJsonMissingPath('data.bank_account')->assertJsonMissingPath('data.account')->assertJsonMissingPath('meta.owed')->assertJsonPath('meta.balance.left', 21);
        $this->as($this->worker)->getJson($url)->assertJsonPath('data.salary.basic', '900.00')
            ->assertJsonPath('data.bank_account', 'B1')->assertJsonPath('data.documents.0.number', 'N1')->assertJsonMissingPath('data.notes');
        $this->as($this->hr)->getJson($url)->assertJsonPath('data.account.role', 'employee')->assertJsonPath('meta.owed', '0.00');
    }

    #[Test]
    public function a_payslip_is_only_for_hr_and_the_person_it_belongs_to(): void
    {
        $this->workedFebruary($this->manager, $this->worker, $this->helper, $this->stranger);
        $this->as($this->hr)->postJson('/api/payrolls/2026-02/close')->assertOk();
        $id = Payroll::first()->payslips()->where('employee_id', $this->worker->id)->value('id');

        $this->as($this->worker)->getJson('/api/payslips')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $id);
        $this->getJson("/api/payslips/{$id}")->assertOk()->assertJsonPath('data.month', '2026-02');
        $this->as($this->manager)->getJson("/api/payslips/{$id}")->assertNotFound();
        $this->get("/api/payslips/{$id}/pdf")->assertNotFound();
        $this->as($this->hr)->getJson("/api/payslips/{$id}")->assertOk();
        $this->getJson('/api/payslips')->assertOk()->assertJsonCount(0, 'data'); // HR here has no salary of their own
    }

    #[Test]
    public function the_dashboard_shows_each_person_their_part(): void
    {
        $this->punch($this->worker, '2026-03-17 09:00', '2026-03-18 09:30');
        $this->punch($this->helper, '2026-03-18 09:00');

        $this->as($this->hr)->getJson('/api/dashboard')->assertOk()
            ->assertJsonPath('data.team.headcount', 4)->assertJsonPath('data.team.today', ['here' => 1, 'late' => 1, 'missing' => 2, 'leave' => 0])
            ->assertJsonPath('data.team.to_fix_count', 1)->assertJsonPath('data.team.to_fix.0.date', '2026-03-17')
            ->assertJsonPath('data.hr.next_to_close', '2026-02')->assertJsonPath('data.hr.can_close', true)->assertJsonPath('data.mine', null);
        $this->as($this->manager)->getJson('/api/dashboard')->assertJsonPath('data.team.headcount', 2)->assertJsonPath('data.hr', null)
            ->assertJsonPath('data.mine.balance.left', 21);
        $this->as($this->stranger)->getJson('/api/dashboard')->assertJsonPath('data.team', null)->assertJsonPath('data.mine.today.status', 'upcoming');
    }

    #[Test]
    public function hr_is_warned_before_documents_expire(): void
    {
        $this->worker->documents()->createMany([
            ['document_type_id' => $type = $this->documentType(), 'expires_on' => '2026-04-17'], // in 30 days
            ['document_type_id' => $type, 'expires_on' => '2026-04-18'],
            ['document_type_id' => $type, 'expires_on' => '2026-03-01'], // already over
        ]);
        $this->helper->update(['left_on' => '2026-03-01']);
        $this->helper->documents()->create(['document_type_id' => $type, 'expires_on' => '2026-03-20']); // gone, so nobody cares

        $this->as($this->hr)->getJson('/api/dashboard')->assertJsonPath('data.hr.documents_count', 2)
            ->assertJsonPath('data.hr.documents.0.days_left', -17)->assertJsonPath('data.hr.documents.1.days_left', 30);
    }

    #[Test]
    public function settings_are_checked_and_the_first_month_is_fixed_once_payroll_started(): void
    {
        $settings = $this->as($this->hr)->getJson('/api/settings')->assertOk()->json('data');
        $this->putJson('/api/settings', ['overtime_rate' => '1.25'] + $settings)->assertOk()->assertJsonPath('data.overtime_rate', '1.25');
        $this->putJson('/api/settings', ['days_per_month' => 0] + $settings)->assertUnprocessable()->assertJsonValidationErrorFor('days_per_month');

        $this->workedFebruary($this->manager, $this->worker, $this->helper, $this->stranger);
        $this->postJson('/api/payrolls/2026-02/close')->assertOk();
        $this->putJson('/api/settings', ['first_month' => '2026-01'] + $settings)->assertConflict();
        $this->assertSame(1, Shift::count());
    }
}
