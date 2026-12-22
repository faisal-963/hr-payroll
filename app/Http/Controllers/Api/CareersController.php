<?php

namespace App\Http\Controllers\Api;

use App\Enums\CandidateStage;
use App\Http\Controllers\Controller;
use App\Http\Requests\ApplicationRequest;
use App\Models\Vacancy;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;

/** The only part of the app without a sign-in: the open vacancies, and the form to apply for one of them. */
class CareersController extends Controller
{
    public function index(Settings $settings): JsonResponse
    {
        $vacancies = Vacancy::with('position.department')->where('is_open', true)->latest('id')->get();

        return response()->json([
            'data' => $vacancies->map(fn (Vacancy $vacancy) => [
                'id' => $vacancy->id,
                'title' => $vacancy->position->title,
                'department' => $vacancy->position->department->name,
                'description' => $vacancy->description,
            ]),
            'meta' => ['company' => $settings->get('company_name'), 'currency' => $settings->get('currency')],
        ]);
    }

    public function apply(ApplicationRequest $request, Vacancy $vacancy): JsonResponse
    {
        abort_unless($vacancy->is_open, 404);

        // People never see the field "website". Programs that fill in every field do, and get the same answer without being saved.
        if ($request->filled('website')) {
            return response()->json(null, 201);
        }

        $cv = $request->file('cv');
        $vacancy->candidates()->create($request->applicationData() + [
            'stage' => CandidateStage::Applied,
            'source' => __('messages.recruitment.website'),
            'cv_path' => $cv?->store('applications'),
            'cv_name' => $cv?->getClientOriginalName(),
        ]);

        return response()->json(null, 201);
    }
}
