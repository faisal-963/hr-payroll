<?php

namespace App\Services;

use App\Exceptions\ConflictException;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use Illuminate\Support\Collection;

/** Departments inside departments, their positions, and who reports to whom. */
class StructureService
{
    /** @return array{departments: list<array<string, mixed>>, people: list<array<string, mixed>>} Flat lists; the screen builds the trees. */
    public function overview(): array
    {
        $today = now()->toDateString();
        $current = fn ($q) => $q->employedDuring($today, $today);

        return [
            'departments' => Department::with(['positions' => fn ($q) => $q->withCount(['employees' => $current])->orderBy('title')])->orderBy('name')->get()
                ->map(fn (Department $department) => [
                    'id' => $department->id,
                    'name' => $department->name,
                    'parent_id' => $department->parent_id,
                    'positions' => $department->positions->map(fn (Position $p) => [
                        'id' => $p->id, 'title' => $p->title, 'headcount' => $p->headcount, 'filled' => $p->employees_count,
                    ])->all(),
                ])->all(),
            'people' => Employee::employedDuring($today, $today)->with('position.department')->orderBy('name')->get()
                ->map(fn (Employee $e) => [
                    'id' => $e->id, 'name' => $e->name, 'manager_id' => $e->manager_id,
                    'position' => $e->position->title, 'department' => $e->position->department->name,
                ])->all(),
        ];
    }

    /** A department cannot be moved into itself or into one of its own parts: the tree would become a ring. */
    public function ensureNoRing(Department $department, ?int $parentId): void
    {
        /** @var Collection<int, int|null> $parents */
        $parents = Department::pluck('parent_id', 'id');

        for ($id = $parentId; $id !== null; $id = $parents[$id]) {
            if ($id === $department->id) {
                throw new ConflictException(__('messages.structure.ring'));
            }
        }
    }

    public function deleteDepartment(Department $department): void
    {
        if ($department->positions()->exists() || $department->children()->exists()) {
            throw new ConflictException(__('messages.structure.department_used', ['name' => $department->name]));
        }
        $department->delete();
    }

    public function deletePosition(Position $position): void
    {
        if ($position->employees()->exists() || $position->vacancies()->exists()) {
            throw new ConflictException(__('messages.structure.position_used', ['name' => $position->title]));
        }
        $position->delete();
    }
}
