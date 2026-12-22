<?php

namespace App\Models;

use App\Casts\Day;
use App\Enums\CandidateStage;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'vacancy_id', 'name', 'email', 'phone', 'source', 'stage', 'interview_at', 'expected_salary', 'notes',
    'city', 'available_from', 'message', 'education', 'experience', 'cv_path', 'cv_name', 'employee_id',
])]
class Candidate extends Model
{
    protected function casts(): array
    {
        return [
            'stage' => CandidateStage::class, 'interview_at' => 'datetime', 'expected_salary' => 'integer',
            'available_from' => Day::class, 'education' => 'array', 'experience' => 'array',
        ];
    }

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(Vacancy::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
