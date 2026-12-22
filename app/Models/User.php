<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/** A way to sign in. The person behind it, if they work here, is the employee. */
#[Fillable(['name', 'email', 'password', 'role', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory;

    protected $attributes = ['role' => 'employee', 'is_active' => true];

    /** @var list<int>|null */
    private ?array $below = null;

    protected function casts(): array
    {
        return ['password' => 'hashed', 'role' => Role::class, 'is_active' => 'boolean'];
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function isHr(): bool
    {
        return $this->role === Role::Hr;
    }

    /** @return list<int> Employees below this user, read once per request. */
    public function employeeIdsBelow(): array
    {
        $this->loadMissing('employee');

        return $this->below ??= $this->employee ? Employee::idsBelow($this->employee->id) : [];
    }

    public function leadsTeam(): bool
    {
        return $this->employeeIdsBelow() !== [];
    }

    /** @return list<int> */
    public function visibleEmployeeIds(): array
    {
        $this->loadMissing('employee');

        return $this->employee ? [$this->employee->id, ...$this->employeeIdsBelow()] : [];
    }
}
