<?php

namespace App\Models;

use App\Casts\Day;
use App\Enums\LeaveType;
use App\Enums\RequestKind;
use App\Enums\RequestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Something a person asks for and somebody else decides on: leave, a permission, overtime, an advance or a fingerprint that is missing. */
#[Fillable([
    'employee_id', 'kind', 'status', 'leave_type', 'starts_on', 'ends_on', 'days', 'from_time', 'to_time', 'is_paid', 'minutes',
    'amount', 'instalments', 'reason', 'decided_by', 'decided_at', 'decision_note',
])]
class StaffRequest extends Model
{
    protected $table = 'requests'; // "Request" itself would clash with Laravel's HTTP request

    protected $attributes = ['status' => 'pending', 'is_paid' => true];

    protected function casts(): array
    {
        return [
            'kind' => RequestKind::class,
            'status' => RequestStatus::class,
            'leave_type' => LeaveType::class,
            'starts_on' => Day::class,
            'ends_on' => Day::class,
            'decided_at' => 'datetime',
            'amount' => 'integer',
            'is_paid' => 'boolean',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /** How an approved advance is paid back, month by month. */
    public function schedule(): HasMany
    {
        return $this->hasMany(AdvanceInstalment::class, 'request_id')->orderBy('month');
    }

    public function scopeOverlapping(Builder $query, string $from, string $to): void
    {
        $query->where('starts_on', '<=', $to)->where('ends_on', '>=', $from);
    }
}
