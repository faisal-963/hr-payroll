<?php

namespace App\Models;

use App\Services\Attendance\ShiftRules;
use App\Support\Clock;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'starts_at', 'ends_at', 'break_minutes', 'grace_minutes', 'work_days', 'is_flexible', 'late_steps'])]
class Shift extends Model
{
    protected $attributes = ['is_flexible' => false];

    protected function casts(): array
    {
        return ['work_days' => 'array', 'is_flexible' => 'boolean', 'late_steps' => 'array'];
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    /** Minutes after midnight. */
    public function start(): int
    {
        return Clock::minutes($this->starts_at);
    }

    /** Also counted from the midnight of the starting day, so a night shift ends after 1440. */
    public function end(): int
    {
        $end = Clock::minutes($this->ends_at);

        return $end > $this->start() ? $end : $end + Clock::DAY;
    }

    public function rules(): ShiftRules
    {
        return new ShiftRules($this->start(), $this->end(), $this->break_minutes, $this->grace_minutes, $this->is_flexible, $this->late_steps ?? []);
    }

    /** Working time without the break. */
    public function netMinutes(): int
    {
        return $this->end() - $this->start() - $this->break_minutes;
    }
}
