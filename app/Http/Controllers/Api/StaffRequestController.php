<?php

namespace App\Http\Controllers\Api;

use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitRequest;
use App\Http\Resources\StaffRequestResource;
use App\Models\Employee;
use App\Models\StaffRequest;
use App\Models\User;
use App\Services\Requests\RequestService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StaffRequestController extends Controller
{
    private const DETAILS = ['employee', 'decider', 'schedule'];

    public function __construct(private RequestService $requests) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $search = $this->filter($request, 'search');

        $requests = StaffRequest::query()->with(self::DETAILS)
            ->whereHas('employee', fn ($q) => $q->visibleTo($user)
                ->when($search !== null, fn ($q) => $q->whereAny(['name', 'code'], 'like', "%{$search}%")))
            ->when($this->filter($request, 'kind'), fn ($q, $kind) => $q->where('kind', $kind))
            ->when($this->filter($request, 'status'), fn ($q, $status) => $q->where('status', $status))
            ->when($this->filter($request, 'employee_id'), fn ($q, $id) => $q->where('employee_id', $id))
            ->when($request->boolean('awaiting'), fn ($q) => $this->awaiting($q, $user))
            ->latest('id')->paginate(20)->withQueryString();

        return StaffRequestResource::collection($requests);
    }

    /** For the number in the menu: what waits for this user's decision. */
    public function count(Request $request): JsonResponse
    {
        return response()->json(['data' => ['awaiting' => $this->awaiting(StaffRequest::query(), $request->user())->count()]]);
    }

    public function store(SubmitRequest $request): JsonResponse
    {
        $user = $request->user()->load('employee');
        $id = $request->validated('employee_id');
        $employee = $id === null || (int) $id === $user->employee?->id ? $user->employee : Employee::findOrFail($id);
        abort_if($employee === null, 422, __('messages.requests.no_employee'));
        abort_if(! $user->isHr() && ! $employee->is($user->employee), 403);

        $created = $this->requests->submit($employee->load(['salaries', 'shift']), $request->requestData());

        return (new StaffRequestResource($created->load(self::DETAILS)))->response()->setStatusCode(201);
    }

    public function approve(Request $request, StaffRequest $staffRequest): StaffRequestResource
    {
        return $this->answer($this->requests->approve($staffRequest, $request->user(), $this->note($request)));
    }

    public function reject(Request $request, StaffRequest $staffRequest): StaffRequestResource
    {
        return $this->answer($this->requests->reject($staffRequest, $request->user(), $this->note($request)));
    }

    public function cancel(Request $request, StaffRequest $staffRequest): StaffRequestResource
    {
        return $this->answer($this->requests->cancel($staffRequest, $request->user()));
    }

    /** The same rule as StaffRequestPolicy::decide(), as a query. */
    private function awaiting(Builder $query, User $user): Builder
    {
        $user->loadMissing('employee');
        $query->where('status', RequestStatus::Pending)->where('employee_id', '!=', $user->employee?->id ?? 0);

        return $user->isHr() ? $query : $query->whereIn('employee_id', $user->employeeIdsBelow())->where('kind', '!=', 'advance');
    }

    private function note(Request $request): ?string
    {
        return $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null;
    }

    private function answer(StaffRequest $request): StaffRequestResource
    {
        return new StaffRequestResource($request->load(self::DETAILS));
    }
}
