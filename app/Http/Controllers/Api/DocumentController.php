<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DocumentRequest;
use App\Http\Resources\EmployeeResource;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\Employee;
use App\Services\DocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function __construct(private DocumentService $documents) {}

    public function store(DocumentRequest $request, Employee $employee): JsonResponse
    {
        return response()->json(['data' => EmployeeResource::document($this->documents->add($employee, $request->validated())->load('type'))], 201);
    }

    public function update(DocumentRequest $request, Document $document): JsonResponse
    {
        return response()->json(['data' => EmployeeResource::document($this->documents->update($document, $request->validated())->load('type'))]);
    }

    public function destroy(Document $document): Response
    {
        $this->documents->delete($document);

        return response()->noContent();
    }

    /** For HR and the person themself. Always a download, so the browser never opens somebody else's file as a page of this site. */
    public function file(Request $request, Document $document): StreamedResponse
    {
        $user = $request->user()->load('employee');
        abort_unless($user->isHr() || $user->employee?->id === $document->employee_id, 404);
        abort_if($document->file_path === null || ! Storage::exists($document->file_path), 404);

        return Storage::download($document->file_path, $document->file_name);
    }

    public function checklist(): JsonResponse
    {
        return response()->json(['data' => $this->documents->checklist()->map(fn (array $row) => ['employee' => EmployeeResource::ref($row['employee'])] + $row)]);
    }

    public function types(): JsonResponse
    {
        return response()->json(['data' => DocumentType::withCount('documents')->orderByDesc('is_required')->orderBy('name')->get()->map(self::type(...))]);
    }

    public function storeType(Request $request): JsonResponse
    {
        return response()->json(['data' => self::type(DocumentType::create($this->typeData($request)))], 201);
    }

    public function updateType(Request $request, DocumentType $type): JsonResponse
    {
        $type->update($this->typeData($request, $type));

        return response()->json(['data' => self::type($type)]);
    }

    public function destroyType(DocumentType $type): Response
    {
        $this->documents->deleteType($type);

        return response()->noContent();
    }

    private function typeData(Request $request, ?DocumentType $type = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('document_types')->ignore($type)],
            'is_required' => ['required', 'boolean'],
        ]);
    }

    private static function type(DocumentType $type): array
    {
        return ['id' => $type->id, 'name' => $type->name, 'is_required' => $type->is_required, 'documents' => $type->documents_count ?? 0];
    }
}
