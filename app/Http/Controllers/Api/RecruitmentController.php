<?php

namespace App\Http\Controllers\Api;

use App\Enums\CandidateStage;
use App\Http\Controllers\Controller;
use App\Http\Requests\CandidateRequest;
use App\Http\Requests\EmployeeRequest;
use App\Http\Requests\VacancyRequest;
use App\Models\Candidate;
use App\Models\Vacancy;
use App\Services\Recruitment\RecruitmentService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RecruitmentController extends Controller
{
    public function __construct(private RecruitmentService $recruitment) {}

    public function index(): JsonResponse
    {
        $vacancies = Vacancy::with('position.department')
            ->withCount(['candidates', 'candidates as hired_count' => fn ($q) => $q->where('stage', CandidateStage::Hired)])
            ->orderByDesc('is_open')->latest('id')->get();

        return response()->json(['data' => $vacancies->map(fn (Vacancy $v) => self::vacancy($v) + ['candidates' => $v->candidates_count, 'hired' => $v->hired_count])]);
    }

    /** One vacancy with its board of candidates. */
    public function show(Vacancy $vacancy): JsonResponse
    {
        $vacancy->load(['position.department', 'candidates' => fn ($q) => $q->orderBy('interview_at')->orderBy('id')]);

        return response()->json(['data' => self::vacancy($vacancy) + ['candidates' => $vacancy->candidates->map(self::candidate(...))]]);
    }

    public function store(VacancyRequest $request): JsonResponse
    {
        return response()->json(['data' => self::vacancy(Vacancy::create($request->validated())->load('position.department'))], 201);
    }

    public function update(VacancyRequest $request, Vacancy $vacancy): JsonResponse
    {
        $vacancy->update($request->validated());

        return response()->json(['data' => self::vacancy($vacancy->load('position.department'))]);
    }

    public function destroy(Vacancy $vacancy): Response
    {
        $this->recruitment->deleteVacancy($vacancy);

        return response()->noContent();
    }

    public function storeCandidate(CandidateRequest $request, Vacancy $vacancy): JsonResponse
    {
        return response()->json(['data' => self::candidate($vacancy->candidates()->create($request->candidateData() + ['stage' => CandidateStage::Applied]))], 201);
    }

    public function updateCandidate(CandidateRequest $request, Candidate $candidate): JsonResponse
    {
        $candidate->update($request->candidateData());

        return response()->json(['data' => self::candidate($candidate)]);
    }

    public function moveCandidate(Request $request, Candidate $candidate): JsonResponse
    {
        $data = $request->validate(['stage' => ['required', Rule::enum(CandidateStage::class)->except(CandidateStage::Hired)]]);

        return response()->json(['data' => self::candidate($this->recruitment->move($candidate, CandidateStage::from($data['stage'])))]);
    }

    public function hire(EmployeeRequest $request, Candidate $candidate): JsonResponse
    {
        return response()->json(['data' => ['employee_id' => $this->recruitment->hire($candidate, $request->validated())->id]], 201);
    }

    public function destroyCandidate(Candidate $candidate): Response
    {
        $this->recruitment->deleteCandidate($candidate);

        return response()->noContent();
    }

    public function cv(Candidate $candidate): StreamedResponse
    {
        abort_if($candidate->cv_path === null || ! Storage::exists($candidate->cv_path), 404);

        return Storage::download($candidate->cv_path, $candidate->cv_name);
    }

    private static function vacancy(Vacancy $vacancy): array
    {
        return [
            'id' => $vacancy->id,
            'position' => ['id' => $vacancy->position->id, 'title' => $vacancy->position->title],
            'department' => $vacancy->position->department->name,
            'openings' => $vacancy->openings,
            'is_open' => $vacancy->is_open,
            'description' => $vacancy->description,
            'created_at' => $vacancy->created_at->toIso8601String(),
        ];
    }

    private static function candidate(Candidate $candidate): array
    {
        return $candidate->only(['id', 'vacancy_id', 'name', 'email', 'phone', 'source', 'notes', 'city', 'message', 'cv_name', 'employee_id']) + [
            'available_from' => $candidate->available_from?->toDateString(),
            'education' => $candidate->education ?? [],
            'experience' => $candidate->experience ?? [],
            'stage' => $candidate->stage->value,
            'interview_at' => $candidate->interview_at?->format('Y-m-d\TH:i'),
            'expected_salary' => $candidate->expected_salary === null ? null : Money::format($candidate->expected_salary),
        ];
    }
}
