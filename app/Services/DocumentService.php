<?php

namespace App\Services;

use App\Exceptions\ConflictException;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\Employee;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/** The papers of the employees. The scans are on the private disk: they are only reachable through the API, never by a link. */
class DocumentService
{
    /** @param array<string, mixed> $data */
    public function add(Employee $employee, array $data): Document
    {
        return $employee->documents()->create($this->withFile($employee->id, $data));
    }

    /** @param array<string, mixed> $data Without a new file, the old one stays. */
    public function update(Document $document, array $data): Document
    {
        $old = $document->file_path;
        $document->update($this->withFile($document->employee_id, $data));
        if ($old !== null && $old !== $document->file_path) {
            Storage::delete($old);
        }

        return $document;
    }

    public function delete(Document $document): void
    {
        $document->delete();
        if ($document->file_path !== null) {
            Storage::delete($document->file_path);
        }
    }

    public function deleteType(DocumentType $type): void
    {
        if ($type->documents()->exists()) {
            throw new ConflictException(__('messages.documents.type_used', ['name' => $type->name]));
        }
        $type->delete();
    }

    /**
     * Who still has to hand in what. A paper that has expired counts as missing.
     *
     * @return Collection<int, array{employee: Employee, received: list<string>, missing: list<string>}> the least complete first
     */
    public function checklist(): Collection
    {
        $today = now()->toDateString();
        $required = DocumentType::where('is_required', true)->orderBy('name')->pluck('name', 'id');

        return Employee::employedDuring($today, $today)->with('documents')->orderBy('name')->get()
            ->map(function (Employee $employee) use ($required, $today) {
                $valid = $employee->documents->filter(fn (Document $d) => $d->expires_on === null || $d->expires_on->toDateString() >= $today)->pluck('document_type_id');

                return [
                    'employee' => $employee,
                    'received' => $required->only($valid)->values()->all(),
                    'missing' => $required->except($valid)->values()->all(),
                ];
            })
            ->sortByDesc(fn (array $row) => count($row['missing']))->values();
    }

    /** @param array<string, mixed> $data */
    private function withFile(int $employeeId, array $data): array
    {
        $file = $data['file'] ?? null;
        unset($data['file']);

        return $file instanceof UploadedFile
            ? $data + ['file_path' => $file->store("documents/{$employeeId}"), 'file_name' => $file->getClientOriginalName()]
            : $data;
    }
}
