<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use App\Models\Vacancy;
use PHPUnit\Framework\Attributes\Test;

/** People, their salaries and accounts, the structure they are in, and how they got here. */
class EmployeeTest extends HrTestCase
{
    private function form(array $changes = []): array
    {
        return $changes + [
            'code' => '77', 'name' => 'Lina Haddad', 'position_id' => $this->worker->position_id, 'shift_id' => $this->worker->shift_id,
            'manager_id' => $this->manager->id, 'hired_on' => '2026-03-01', 'annual_leave_days' => 21, 'basic' => '800.50', 'allowances' => '50',
        ];
    }

    #[Test]
    public function hr_adds_changes_and_deletes_an_employee(): void
    {
        $this->as($this->hr)->getJson('/api/employees/next-code')->assertJsonPath('data.code', '14');
        $id = $this->postJson('/api/employees', $this->form())->assertCreated()
            ->assertJsonPath('data.salary', ['id' => 5, 'from_month' => '2026-03', 'basic' => '800.50', 'allowances' => '50.00'])->json('data.id');

        $this->postJson('/api/employees', $this->form())->assertUnprocessable()->assertJsonValidationErrorFor('code');
        $this->putJson("/api/employees/{$id}", $this->form(['name' => 'Lina H.']))->assertOk()->assertJsonPath('data.name', 'Lina H.');
        $this->getJson('/api/employees?search=Lina')->assertJsonCount(1, 'data');
        $this->deleteJson("/api/employees/{$id}")->assertNoContent();
        $this->assertDatabaseMissing('salaries', ['employee_id' => $id]);
    }

    #[Test]
    public function somebody_with_records_gets_a_last_day_instead_of_being_deleted(): void
    {
        $this->punch($this->stranger, '2026-03-17 09:00');
        $this->as($this->hr)->deleteJson("/api/employees/{$this->stranger->id}")->assertConflict();

        $form = $this->form(['code' => '13', 'hired_on' => '2020-01-01', 'manager_id' => null]);
        $this->putJson("/api/employees/{$this->stranger->id}", ['left_on' => '2026-03-31'] + $form)->assertOk();
        $this->assertTrue($this->stranger->user()->first()->is_active); // still here until then

        $this->putJson("/api/employees/{$this->stranger->id}", ['left_on' => '2026-03-17'] + $form)->assertOk()->assertJsonPath('data.is_current', false);
        $this->assertFalse($this->stranger->user()->first()->is_active);
        $this->getJson('/api/employees')->assertJsonCount(3, 'data');
        $this->getJson('/api/employees?left=1')->assertJsonCount(1, 'data');
    }

    #[Test]
    public function nobody_can_report_to_themselves_or_to_somebody_below_them(): void
    {
        foreach ([$this->manager, $this->helper] as $wrong) {
            $this->as($this->hr)->putJson("/api/employees/{$this->manager->id}", $this->form(['code' => '10', 'manager_id' => $wrong->id]))
                ->assertUnprocessable()->assertJsonValidationErrorFor('manager_id');
        }
    }

    #[Test]
    public function a_raise_counts_from_its_month_on(): void
    {
        $url = "/api/employees/{$this->worker->id}/salary";
        $this->as($this->hr)->putJson($url, ['from_month' => '2026-04', 'basic' => '1000', 'allowances' => '0'])->assertOk();

        $worker = $this->worker->fresh('salaries');
        $this->assertSame([90000, 90000, 100000], array_map(fn (string $month) => $worker->salaryIn($month)->basic, ['2019-01', '2026-03', '2026-04']));

        $this->putJson($url, ['from_month' => '2026-04', 'basic' => '1100', 'allowances' => '0'])->assertOk(); // a correction, not a second one
        $this->assertSame(2, $worker->salaries()->count());

        $this->deleteJson("/api/salaries/{$worker->salaries()->get()->last()->id}")->assertNoContent();
        $this->deleteJson("/api/salaries/{$worker->salaries()->first()->id}")->assertConflict();
    }

    #[Test]
    public function an_account_can_be_given_changed_and_closed(): void
    {
        $employee = Employee::factory()->earning(500)->create();
        $url = "/api/employees/{$employee->id}/account";
        $account = ['email' => 'new@example.com', 'role' => 'employee', 'is_active' => true];

        $this->as($this->hr)->putJson($url, $account)->assertUnprocessable()->assertJsonValidationErrorFor('password');
        $this->putJson($url, $account + ['password' => 'secret123'])->assertOk();
        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertSame($employee->id, $user->employee->id);

        $user->createToken('api');
        $this->putJson($url, ['role' => 'hr'] + $account)->assertOk(); // the password stays
        $this->assertSame(1, $user->tokens()->count());
        $this->putJson($url, ['is_active' => false] + $account)->assertOk();
        $this->assertSame(0, $user->tokens()->count());
    }

    #[Test]
    public function documents_belong_to_an_employee(): void
    {
        $id = $this->as($this->hr)->postJson("/api/employees/{$this->worker->id}/documents", ['type' => 'passport', 'number' => 'N 1', 'expires_on' => '2027-01-01'])
            ->assertCreated()->json('data.id');
        $this->putJson("/api/documents/{$id}", ['type' => 'identity'])->assertOk()->assertJsonPath('data.type', 'identity');
        $this->postJson("/api/employees/{$this->worker->id}/documents", ['type' => 'tattoo'])->assertUnprocessable();
        $this->deleteJson("/api/documents/{$id}")->assertNoContent();
    }

    #[Test]
    public function departments_form_a_tree_without_rings(): void
    {
        $this->as($this->hr);
        $a = $this->postJson('/api/departments', ['name' => 'A'])->assertCreated()->json('data.id');
        $b = $this->postJson('/api/departments', ['name' => 'B', 'parent_id' => $a])->assertCreated()->json('data.id');

        $this->putJson("/api/departments/{$a}", ['name' => 'A', 'parent_id' => $b])->assertConflict();
        $this->putJson("/api/departments/{$a}", ['name' => 'A', 'parent_id' => $a])->assertConflict();
        $this->deleteJson("/api/departments/{$a}")->assertConflict();
        $this->deleteJson("/api/departments/{$b}")->assertNoContent();
        $this->deleteJson("/api/departments/{$a}")->assertNoContent();
    }

    #[Test]
    public function positions_compare_the_plan_with_the_people(): void
    {
        $department = Department::first();
        $this->as($this->hr)->getJson('/api/structure')->assertOk()
            ->assertJsonPath('data.departments.0.positions.0.filled', 4)->assertJsonPath('data.departments.0.positions.0.headcount', 10)
            ->assertJsonCount(4, 'data.people');

        $id = $this->postJson('/api/positions', ['department_id' => $department->id, 'title' => 'Driver', 'headcount' => 2])->assertCreated()->json('data.id');
        $this->postJson('/api/positions', ['department_id' => $department->id, 'title' => 'Driver', 'headcount' => 2])->assertUnprocessable();
        $this->putJson("/api/positions/{$id}", ['department_id' => $department->id, 'title' => 'Driver', 'headcount' => 3])->assertOk();
        $this->deleteJson("/api/positions/{$id}")->assertNoContent();
        $this->deleteJson("/api/positions/{$this->worker->position_id}")->assertConflict();
    }

    #[Test]
    public function a_candidate_goes_from_applied_to_employee(): void
    {
        $this->as($this->hr);
        $vacancy = $this->postJson('/api/vacancies', ['position_id' => $this->worker->position_id, 'openings' => 1, 'is_open' => true])->assertCreated()->json('data.id');
        $lina = $this->postJson("/api/vacancies/{$vacancy}/candidates", ['name' => 'Lina Haddad', 'expected_salary' => '800'])->assertCreated()
            ->assertJsonPath('data.stage', 'applied')->assertJsonPath('data.expected_salary', '800.00')->json('data.id');

        $this->patchJson("/api/candidates/{$lina}/stage", ['stage' => 'offer'])->assertOk();
        $this->patchJson("/api/candidates/{$lina}/stage", ['stage' => 'hired'])->assertUnprocessable(); // only by hiring
        $this->postJson("/api/candidates/{$lina}/hire", $this->form(['code' => '']))->assertUnprocessable();
        $this->assertSame('offer', Candidate::first()->stage->value);

        $employee = $this->postJson("/api/candidates/{$lina}/hire", $this->form())->assertCreated()->json('data.employee_id');
        $this->getJson("/api/vacancies/{$vacancy}")->assertJsonPath('data.is_open', false)->assertJsonPath('data.candidates.0.employee_id', $employee);

        $this->postJson("/api/candidates/{$lina}/hire", $this->form(['code' => '78']))->assertConflict();
        $this->patchJson("/api/candidates/{$lina}/stage", ['stage' => 'offer'])->assertConflict();
        $this->deleteJson("/api/candidates/{$lina}")->assertConflict();
        $this->deleteJson("/api/vacancies/{$vacancy}")->assertConflict();
        $this->assertSame(1, Vacancy::count());
        $this->assertSame(1, Position::count());

        // Entered by mistake: the employee goes, the candidate is back where they were.
        $this->deleteJson("/api/employees/{$employee}")->assertNoContent();
        $this->assertSame('offer', Candidate::first()->stage->value);
    }
}
