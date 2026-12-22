<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DepartmentRequest;
use App\Http\Requests\PositionRequest;
use App\Models\Department;
use App\Models\Position;
use App\Services\StructureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class StructureController extends Controller
{
    public function __construct(private StructureService $structure) {}

    public function show(): JsonResponse
    {
        return response()->json(['data' => $this->structure->overview()]);
    }

    public function storeDepartment(DepartmentRequest $request): JsonResponse
    {
        return response()->json(['data' => Department::create($request->validated())->only(['id', 'name', 'parent_id'])], 201);
    }

    public function updateDepartment(DepartmentRequest $request, Department $department): JsonResponse
    {
        $this->structure->ensureNoRing($department, $request->validated('parent_id'));
        $department->update($request->validated());

        return response()->json(['data' => $department->only(['id', 'name', 'parent_id'])]);
    }

    public function destroyDepartment(Department $department): Response
    {
        $this->structure->deleteDepartment($department);

        return response()->noContent();
    }

    public function storePosition(PositionRequest $request): JsonResponse
    {
        return response()->json(['data' => Position::create($request->validated())->only(['id', 'title', 'headcount', 'department_id'])], 201);
    }

    public function updatePosition(PositionRequest $request, Position $position): JsonResponse
    {
        $position->update($request->validated());

        return response()->json(['data' => $position->only(['id', 'title', 'headcount', 'department_id'])]);
    }

    public function destroyPosition(Position $position): Response
    {
        $this->structure->deletePosition($position);

        return response()->noContent();
    }
}
