<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\EquipmentRequest;
use App\Http\Resources\EquipmentResource;
use App\Models\Employee;
use App\Models\Equipment;
use App\Services\EquipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** What the company owns and who has it. */
class EquipmentController extends Controller
{
    public function __construct(private EquipmentService $equipment) {}

    public function index(): AnonymousResourceCollection
    {
        return EquipmentResource::collection(Equipment::with('handovers.employee')->orderBy('name')->orderBy('id')->get());
    }

    public function store(EquipmentRequest $request): JsonResponse
    {
        return $this->show(Equipment::create($request->validated()))->response()->setStatusCode(201);
    }

    public function update(EquipmentRequest $request, Equipment $equipment): EquipmentResource
    {
        $equipment->update($request->validated());

        return $this->show($equipment);
    }

    public function destroy(Equipment $equipment): Response
    {
        $this->equipment->delete($equipment);

        return response()->noContent();
    }

    public function handOver(Request $request, Equipment $equipment): EquipmentResource
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'given_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $this->equipment->handOver($equipment, Employee::findOrFail($data['employee_id']), $data['given_on'], $data['note'] ?? null);

        return $this->show($equipment);
    }

    public function takeBack(Request $request, Equipment $equipment): EquipmentResource
    {
        $data = $request->validate([
            'returned_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $this->equipment->takeBack($equipment, $data['returned_on'], $data['note'] ?? null);

        return $this->show($equipment);
    }

    private function show(Equipment $equipment): EquipmentResource
    {
        return new EquipmentResource($equipment->load('handovers.employee'));
    }
}
