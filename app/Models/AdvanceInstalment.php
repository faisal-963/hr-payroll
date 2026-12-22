<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['request_id', 'month', 'amount', 'payslip_id'])]
class AdvanceInstalment extends Model
{
    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(StaffRequest::class, 'request_id');
    }
}
