<?php

namespace App\Models;

use App\Casts\Day;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['employee_id', 'document_type_id', 'number', 'expires_on', 'file_path', 'file_name'])]
class Document extends Model
{
    protected function casts(): array
    {
        return ['expires_on' => Day::class];
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class, 'document_type_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
