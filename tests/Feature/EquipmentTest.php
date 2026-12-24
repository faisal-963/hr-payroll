<?php

namespace Tests\Feature;

use App\Models\Equipment;
use PHPUnit\Framework\Attributes\Test;

/** What the company owns, who has it, and what has to come back. Today is 18 March 2026. */
class EquipmentTest extends HrTestCase
{
    #[Test]
    public function it_goes_from_person_to_person_and_remembers_them_all(): void
    {
        $id = $this->laptop();

        $this->give($id, '2026-03-01', $this->worker->id, 'New battery')->assertOk()
            ->assertJsonPath('data.handovers.0.employee.id', $this->worker->id)->assertJsonPath('data.handovers.0.returned_on', null);
        $this->postJson("/api/equipment/{$id}/take-back", ['returned_on' => '2026-03-10', 'note' => 'Scratched'])->assertOk()
            ->assertJsonPath('data.handovers.0.returned_on', '2026-03-10')->assertJsonPath('data.handovers.0.return_note', 'Scratched');

        $this->give($id, '2026-03-10', $this->helper->id)->assertOk()->assertJsonCount(2, 'data.handovers')
            ->assertJsonPath('data.handovers.0.employee.id', $this->helper->id)->assertJsonPath('data.handovers.1.note', 'New battery');
    }

    #[Test]
    public function only_one_person_can_have_it(): void
    {
        $id = $this->laptop();
        $this->postJson("/api/equipment/{$id}/take-back", ['returned_on' => '2026-03-10'])->assertConflict();

        $this->give($id, '2026-03-01')->assertOk();
        $this->give($id, '2026-03-02', $this->helper->id)->assertConflict();
        $this->deleteJson("/api/equipment/{$id}")->assertConflict();
    }

    #[Test]
    public function the_days_have_to_make_sense(): void
    {
        $id = $this->laptop();
        $this->give($id, '2026-03-19')->assertJsonValidationErrorFor('given_on'); // tomorrow
        $this->give($id, '2019-12-31')->assertJsonValidationErrorFor('given_on'); // before the person was hired

        $this->give($id, '2026-03-05')->assertOk();
        $this->postJson("/api/equipment/{$id}/take-back", ['returned_on' => '2026-03-04'])->assertJsonValidationErrorFor('returned_on');
        $this->postJson("/api/equipment/{$id}/take-back", ['returned_on' => '2026-03-08'])->assertOk();
        $this->give($id, '2026-03-07', $this->helper->id)->assertJsonValidationErrorFor('given_on'); // it was still with the worker
    }

    #[Test]
    public function people_see_what_they_have_and_their_manager_does_not(): void
    {
        $this->give($this->laptop(), '2026-03-01')->assertOk();
        $returned = $this->laptop('LT-2');
        $this->give($returned, '2026-03-01')->assertOk();
        $this->postJson("/api/equipment/{$returned}/take-back", ['returned_on' => '2026-03-02'])->assertOk();

        $url = "/api/employees/{$this->worker->id}";
        $this->as($this->worker)->getJson($url)->assertJsonCount(1, 'data.equipment')->assertJsonPath('data.equipment.0.serial', 'LT-1');
        $this->as($this->manager)->getJson($url)->assertOk()->assertJsonMissingPath('data.equipment');
        $this->getJson('/api/equipment')->assertForbidden();
    }

    #[Test]
    public function hr_is_told_what_people_who_leave_still_have(): void
    {
        $this->give($this->laptop(), '2026-03-01')->assertOk();
        $this->getJson('/api/dashboard')->assertJsonPath('data.hr.equipment_to_collect', 0);

        $this->worker->update(['left_on' => '2026-03-31']);
        $this->getJson('/api/dashboard')->assertJsonPath('data.hr.equipment_to_collect', 1);
        $this->getJson('/api/equipment')->assertJsonPath('data.0.handovers.0.employee_left_on', '2026-03-31');
    }

    #[Test]
    public function a_serial_number_exists_once_and_a_person_with_a_history_stays(): void
    {
        $id = $this->laptop();
        $this->postJson('/api/equipment', ['name' => 'Another', 'kind' => 'computer', 'serial' => 'LT-1'])->assertJsonValidationErrorFor('serial');
        $this->putJson("/api/equipment/{$id}", ['name' => 'Laptop 15"', 'kind' => 'computer', 'serial' => 'LT-1'])->assertOk()->assertJsonPath('data.name', 'Laptop 15"');

        $this->give($id, '2026-03-01', $this->stranger->id)->assertOk();
        $this->deleteJson("/api/employees/{$this->stranger->id}")->assertConflict();
        $this->postJson("/api/equipment/{$id}/take-back", ['returned_on' => '2026-03-02'])->assertOk();
        $this->deleteJson("/api/equipment/{$id}")->assertNoContent();
        $this->assertSame(0, Equipment::count());
    }

    private function laptop(string $serial = 'LT-1'): int
    {
        return $this->as($this->hr)->postJson('/api/equipment', ['name' => 'Laptop', 'kind' => 'computer', 'serial' => $serial])->assertCreated()->json('data.id');
    }

    private function give(int $id, string $day, ?int $employee = null, ?string $note = null)
    {
        return $this->postJson("/api/equipment/{$id}/hand-over", ['employee_id' => $employee ?? $this->worker->id, 'given_on' => $day, 'note' => $note]);
    }
}
