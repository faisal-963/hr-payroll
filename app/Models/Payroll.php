<?php

namespace App\Models;

use App\Casts\Day;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['month', 'closed_by', 'paid_on'])]
class Payroll extends Model
{
    protected function casts(): array
    {
        return ['paid_on' => Day::class];
    }

    public function payslips(): HasMany
    {
        return $this->hasMany(Payslip::class);
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /** The last closed month. Nothing that belongs to it, or to an earlier month, may change any more. */
    public static function lastClosed(): ?string
    {
        return self::max('month');
    }
}
