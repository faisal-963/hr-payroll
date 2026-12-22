<?php

namespace App\Models;

use App\Enums\AdjustmentKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['employee_id', 'month', 'kind', 'amount', 'minutes', 'reason'])]
class Adjustment extends Model
{
    protected function casts(): array
    {
        return ['kind' => AdjustmentKind::class, 'amount' => 'integer'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
