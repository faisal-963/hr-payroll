<?php

namespace App\Services;

use App\Exceptions\ConflictException;
use App\Models\Candidate;
use App\Models\Employee;
use App\Models\Salary;
use App\Models\User;
use App\Services\Payroll\PayrollLock;
use App\Services\Requests\RequestService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class EmployeeService
{
    public function __construct(private PayrollLock $lock, private RequestService $requests) {}

    /** @param array<string, mixed> $data */
    public function create(array $data): Employee
    {
        return DB::transaction(function () use ($data) {
            $employee = Employee::create($data);
            $employee->salaries()->create([
                'from_month' => $employee->hired_on->format('Y-m'),
                'basic' => Money::toMinor($data['basic']),
                'allowances' => Money::toMinor($data['allowances'] ?? '0'),
            ]);

            return $employee;
        });
    }

    /** @param array<string, mixed> $data */
    public function update(Employee $employee, array $data): Employee
    {
        return DB::transaction(function () use ($employee, $data) {
            $before = $employee->only(['hired_on', 'left_on']);
            $employee->fill($data);

            // Changing one of these would change what a closed month was calculated from.
            foreach (['hired_on', 'left_on'] as $date) {
                [$old, $new] = [$before[$date]?->toDateString(), $employee->$date?->toDateString()];
                if ($old !== $new) {
                    foreach (array_filter([$old, $new]) as $day) {
                        $this->lock->ensureOpen($day);
                    }
                }
            }
            if ($employee->manager_id !== null && in_array($employee->manager_id, [$employee->id, ...Employee::idsBelow($employee->id)], true)) {
                throw ValidationException::withMessages(['manager_id' => [__('messages.employees.ring')]]);
            }

            $employee->save();
            if ($employee->wasChanged('shift_id')) {
                $this->requests->recountLeave('0000-01-01', '9999-12-31', $employee->id);
            }
            if ($employee->left_on?->isPast()) {
                $this->closeAccount($employee);
            }

            return $employee;
        });
    }

    /** A raise, or a correction of one: one row per month. */
    public function setSalary(Employee $employee, string $month, string $basic, string $allowances): Salary
    {
        $this->lock->ensureOpen($month);

        return $employee->salaries()->updateOrCreate(
            ['from_month' => $month],
            ['basic' => Money::toMinor($basic), 'allowances' => Money::toMinor($allowances)],
        );
    }

    public function removeSalary(Salary $salary): void
    {
        $this->lock->ensureOpen($salary->from_month);
        if (Salary::where('employee_id', $salary->employee_id)->count() === 1) {
            throw new ConflictException(__('messages.employees.only_salary'));
        }
        $salary->delete();
    }

    /** Creates the sign-in of a person, or changes it. An empty password keeps the current one. */
    public function saveAccount(Employee $employee, array $data): User
    {
        return DB::transaction(function () use ($employee, $data) {
            $user = $employee->user ?? new User;
            $user->fill(['name' => $employee->name] + array_filter($data, fn ($value) => $value !== null))->save();
            $employee->user()->associate($user)->save();

            // Signed out everywhere at once: after a password reset, old sessions must not live on.
            if (! $user->is_active || $user->wasChanged('password')) {
                $user->tokens()->delete();
            }

            return $user;
        });
    }

    /** Only somebody entered by mistake. Everyone else gets a last day, so the past keeps its names. */
    public function delete(Employee $employee): void
    {
        if ($employee->punches()->exists() || $employee->requests()->exists() || $employee->adjustments()->exists() || $employee->payslips()->exists() || $employee->reports()->exists() || $employee->handovers()->exists()) {
            throw new ConflictException(__('messages.employees.has_records', ['name' => $employee->name]));
        }

        DB::transaction(function () use ($employee) {
            Candidate::where('employee_id', $employee->id)->update(['employee_id' => null, 'stage' => 'offer']);
            $user = $employee->user;
            $employee->delete();
            Storage::deleteDirectory("documents/{$employee->id}");
            $user?->tokens()->delete();
            $user?->update(['is_active' => false]);
        });
    }

    private function closeAccount(Employee $employee): void
    {
        $employee->user?->update(['is_active' => false]);
        $employee->user?->tokens()->delete();
    }
}
