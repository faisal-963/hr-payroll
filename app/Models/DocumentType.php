<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Contract, identity card, … HR decides which there are, and which of them everybody must hand in. */
#[Fillable(['name', 'is_required'])]
class DocumentType extends Model
{
    protected function casts(): array
    {
        return ['is_required' => 'boolean'];
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }
}
