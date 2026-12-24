<?php

namespace App\Models;

use App\Casts\Day;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One person having one piece of equipment, until they bring it back. */
#[Fillable(['equipment_id', 'employee_id', 'given_on', 'returned_on', 'note', 'return_note'])]
class Handover extends Model
{
    protected function casts(): array
    {
        return ['given_on' => Day::class, 'returned_on' => Day::class];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** Still with somebody who has left, or whose last day is already known. */
    public function scopeToCollect(Builder $query): void
    {
        $query->whereNull('returned_on')->whereHas('employee', fn (Builder $q) => $q->whereNotNull('left_on'));
    }
}
