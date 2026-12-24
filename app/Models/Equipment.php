<?php

namespace App\Models;

use App\Enums\EquipmentKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Something of the company that people take with them: a laptop, a van, a key. */
#[Fillable(['name', 'kind', 'serial', 'notes'])]
class Equipment extends Model
{
    protected $table = 'equipment';

    protected function casts(): array
    {
        return ['kind' => EquipmentKind::class];
    }

    /** Everybody who ever had it, the last one first. */
    public function handovers(): HasMany
    {
        return $this->hasMany(Handover::class)->latest('given_on')->latest('id');
    }

    /** The handover that is still open. None: it is in the store. */
    public function current(): HasOne
    {
        return $this->hasOne(Handover::class)->whereNull('returned_on');
    }
}
