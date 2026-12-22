<?php

namespace App\Models;

use App\Casts\Day;
use App\Enums\DocumentType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['employee_id', 'type', 'number', 'expires_on'])]
class Document extends Model
{
    protected function casts(): array
    {
        return ['type' => DocumentType::class, 'expires_on' => Day::class];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
