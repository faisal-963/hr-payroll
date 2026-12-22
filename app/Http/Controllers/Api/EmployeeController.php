<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AccountRequest;
use App\Http\Requests\DocumentRequest;
use App\Http\Requests\EmployeeRequest;
use App\Http\Requests\SalaryRequest;
use App\Http\Resources\EmployeeResource;
use App\Models\Document;
use App\Models\Employee;
use App\Models\Salary;
use App\Services\EmployeeService;
use App\Services\Requests\LeaveBalance;
use App\Services\Requests\RequestService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class EmployeeController extends Controller
{
    private const DETAILS = ['position.department', 'manager', 'shift', 'salaries', 'documents', 'user'];

    public function __construct(private EmployeeService $employees) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $search = $this->filter($request, 'search');
        $today = now()->toDateString();

        $employees = Employee::query()
            ->visibleTo($request->user())
            ->with(['position.department', 'manager', 'shift'])
            ->when($search !== null, fn ($q) => $q->where(fn ($q) => $q
                ->whereAny(['name', 'code', 'email', 'phone'], 'like', "%{$search}%")
                ->orWhereHas('position', fn ($q) => $q->where('title', 'like', "%{$search}%"))))
            ->when($this->filter($request, 'department_id'), fn ($q, $id) => $q->whereHas('position', fn ($q) => $q->where('department_id', $id)))
            ->when($request->boolean('left'), fn ($q) => $q->where('left_on', '<', $today), fn ($q) => $q
                ->where(fn ($q) => $q->whereNull('left_on')->orWhere('left_on', '>=', $today)))
            ->orderBy('name')->orderBy('id')
            ->paginate(25)->withQueryString();

        return EmployeeResource::collection($employees);
    }

    public function show(Request $request, Employee $employee, LeaveBalance $balance, RequestService $requests): EmployeeResource
    {
        $extra = ['balance' => $balance->of($employee, now()->year)];
        if ($request->user()->isHr() || $request->user()->id === $employee->user_id) {
            $extra['owed'] = Money::format($requests->owed($employee));
        }

        return (new EmployeeResource($employee->load(self::DETAILS)))->additional(['meta' => $extra]);
    }

    /** The next free number, offered in the form of a new employee. */
    public function nextCode(): JsonResponse
    {
        $highest = Employee::pluck('code')->filter(fn (string $code) => ctype_digit($code))->max(fn (string $code) => (int) $code);

        return response()->json(['data' => ['code' => (string) ($highest + 1)]]);
    }

    public function store(EmployeeRequest $request): JsonResponse
    {
        $employee = $this->employees->create($request->validated());

        return (new EmployeeResource($employee->load(self::DETAILS)))->response()->setStatusCode(201);
    }

    public function update(EmployeeRequest $request, Employee $employee): EmployeeResource
    {
        return new EmployeeResource($this->employees->update($employee, $request->validated())->load(self::DETAILS));
    }

    public function destroy(Employee $employee): Response
    {
        $this->employees->delete($employee);

        return response()->noContent();
    }

    public function saveSalary(SalaryRequest $request, Employee $employee): JsonResponse
    {
        $data = $request->validated();

        return response()->json(['data' => EmployeeResource::salary($this->employees->setSalary($employee, $data['from_month'], $data['basic'], $data['allowances']))]);
    }

    public function destroySalary(Salary $salary): Response
    {
        $this->employees->removeSalary($salary);

        return response()->noContent();
    }

    public function saveAccount(AccountRequest $request, Employee $employee): JsonResponse
    {
        $user = $this->employees->saveAccount($employee, $request->validated());

        return response()->json(['data' => $user->only(['email', 'role', 'is_active'])]);
    }

    public function storeDocument(DocumentRequest $request, Employee $employee): JsonResponse
    {
        return response()->json(['data' => EmployeeResource::document($employee->documents()->create($request->validated()))], 201);
    }

    public function updateDocument(DocumentRequest $request, Document $document): JsonResponse
    {
        $document->update($request->validated());

        return response()->json(['data' => EmployeeResource::document($document)]);
    }

    public function destroyDocument(Document $document): Response
    {
        $document->delete();

        return response()->noContent();
    }
}
