<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['payroll_id', 'employee_id', 'gross', 'deductions', 'net', 'lines', 'attendance', 'profile'])]
class Payslip extends Model
{
    protected function casts(): array
    {
        return ['gross' => 'integer', 'deductions' => 'integer', 'net' => 'integer', 'lines' => 'array', 'attendance' => 'array', 'profile' => 'array'];
    }

    public function payroll(): BelongsTo
    {
        return $this->belongsTo(Payroll::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
