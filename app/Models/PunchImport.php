<?php

namespace App\Models;

use App\Casts\Day;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'filename', 'added', 'duplicates', 'skipped', 'first_day', 'last_day'])]
class PunchImport extends Model
{
    protected function casts(): array
    {
        return ['first_day' => Day::class, 'last_day' => Day::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function punches(): HasMany
    {
        return $this->hasMany(Punch::class);
    }
}
