<?php

namespace App\Services\Recruitment;

use App\Enums\CandidateStage;
use App\Exceptions\ConflictException;
use App\Models\Candidate;
use App\Models\Employee;
use App\Models\Vacancy;
use App\Services\EmployeeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class RecruitmentService
{
    public function __construct(private EmployeeService $employees) {}

    /** "Hired" is not a stage to be picked: it comes from hire(), which also creates the employee. */
    public function move(Candidate $candidate, CandidateStage $stage): Candidate
    {
        if ($candidate->stage === CandidateStage::Hired) {
            throw new ConflictException(__('messages.recruitment.already_hired', ['name' => $candidate->name]));
        }
        $candidate->update(['stage' => $stage]);

        return $candidate;
    }

    /** @param array<string, mixed> $data the new employee */
    public function hire(Candidate $candidate, array $data): Employee
    {
        return DB::transaction(function () use ($candidate, $data) {
            $candidate = Candidate::lockForUpdate()->findOrFail($candidate->id);
            if ($candidate->stage === CandidateStage::Hired) {
                throw new ConflictException(__('messages.recruitment.already_hired', ['name' => $candidate->name]));
            }

            $employee = $this->employees->create($data);
            $candidate->update(['stage' => CandidateStage::Hired, 'employee_id' => $employee->id]);

            $vacancy = $candidate->vacancy;
            if ($vacancy->candidates()->where('stage', CandidateStage::Hired)->count() >= $vacancy->openings) {
                $vacancy->update(['is_open' => false]);
            }

            return $employee;
        });
    }

    public function deleteVacancy(Vacancy $vacancy): void
    {
        if ($vacancy->candidates()->exists()) {
            throw new ConflictException(__('messages.recruitment.has_candidates'));
        }
        $vacancy->delete();
    }

    public function deleteCandidate(Candidate $candidate): void
    {
        if ($candidate->stage === CandidateStage::Hired) {
            throw new ConflictException(__('messages.recruitment.already_hired', ['name' => $candidate->name]));
        }
        $candidate->delete();
        if ($candidate->cv_path !== null) {
            Storage::delete($candidate->cv_path);
        }
    }
}
