<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Shift;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Employee> Somebody who has worked 09:00–17:00, Sunday to Thursday, for years. */
class EmployeeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->numerify('9####'),
            'name' => fake()->name(),
            'position_id' => fn () => Position::firstOrCreate(
                ['department_id' => Department::firstOrCreate(['name' => 'Production'])->id, 'title' => 'Technician'],
                ['headcount' => 10],
            )->id,
            'shift_id' => fn () => Shift::firstOrCreate(
                ['name' => 'Morning'],
                ['starts_at' => '09:00', 'ends_at' => '17:00', 'break_minutes' => 0, 'grace_minutes' => 10, 'work_days' => [0, 1, 2, 3, 4]],
            )->id,
            'hired_on' => '2020-01-01',
        ];
    }

    /** In whole currency units. */
    public function earning(int $basic, int $allowances = 0): static
    {
        return $this->afterCreating(fn (Employee $employee) => $employee->salaries()->create([
            'from_month' => $employee->hired_on->format('Y-m'), 'basic' => $basic * 100, 'allowances' => $allowances * 100,
        ]));
    }
}
