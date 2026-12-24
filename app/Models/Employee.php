<?php

namespace App\Models;

use App\Casts\Day;
use App\Enums\WorkMode;
use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'name', 'email', 'phone', 'position_id', 'manager_id', 'shift_id', 'user_id', 'work_mode', 'hired_on', 'left_on',
    'annual_leave_days', 'bank_name', 'bank_account', 'notes',
])]
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    protected $attributes = ['annual_leave_days' => 21, 'work_mode' => 'on_site'];

    protected function casts(): array
    {
        return [
            'work_mode' => WorkMode::class,
            'hired_on' => Day::class,
            'left_on' => Day::class,
        ];
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(self::class, 'manager_id');
    }

    /** The usual shift. ShiftCalendar knows which one applies on a given day. */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function salaries(): HasMany
    {
        return $this->hasMany(Salary::class)->orderBy('from_month');
    }

    /** The salary that applied in a month: the last one that had started by then. */
    public function salaryIn(string $month): ?Salary
    {
        return $this->salaries->last(fn (Salary $salary) => $salary->from_month <= $month) ?? $this->salaries->first();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /** Equipment of the company that this person has right now. */
    public function held(): HasMany
    {
        return $this->handovers()->whereNull('returned_on')->orderBy('given_on');
    }

    public function handovers(): HasMany
    {
        return $this->hasMany(Handover::class);
    }

    public function punches(): HasMany
    {
        return $this->hasMany(Punch::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(StaffRequest::class);
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(Adjustment::class);
    }

    public function payslips(): HasMany
    {
        return $this->hasMany(Payslip::class);
    }

    public function employedOn(string $day): bool
    {
        return $this->hired_on->toDateString() <= $day && ($this->left_on === null || $day <= $this->left_on->toDateString());
    }

    /** Employed on at least one day of the range. */
    public function scopeEmployedDuring(Builder $query, string $from, string $to): void
    {
        $query->where('hired_on', '<=', $to)
            ->where(fn (Builder $q) => $q->whereNull('left_on')->orWhere('left_on', '>=', $from));
    }

    /** The access rule of the whole app: HR sees everybody, everyone else themselves and the people below them. */
    public function scopeVisibleTo(Builder $query, User $viewer): void
    {
        if (! $viewer->isHr()) {
            $query->whereIn($this->qualifyColumn('id'), $viewer->visibleEmployeeIds());
        }
    }

    /**
     * Everybody below this person: their reports, the reports of those, and so on.
     * One query for the whole structure, then a walk in memory.
     *
     * @return list<int>
     */
    public static function idsBelow(int $id): array
    {
        $reports = self::query()->whereNotNull('manager_id')->get(['id', 'manager_id'])->groupBy('manager_id');
        $below = [];
        $queue = [$id];

        while (($current = array_shift($queue)) !== null) {
            foreach ($reports->get($current, []) as $report) {
                if (! in_array($report->id, $below, true)) {
                    $below[] = $queue[] = $report->id;
                }
            }
        }

        return $below;
    }
}
