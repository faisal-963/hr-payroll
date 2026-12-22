<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** What a person earns from a month on, until the next row. */
#[Fillable(['employee_id', 'from_month', 'basic', 'allowances'])]
class Salary extends Model
{
    protected function casts(): array
    {
        return ['basic' => 'integer', 'allowances' => 'integer'];
    }
}
