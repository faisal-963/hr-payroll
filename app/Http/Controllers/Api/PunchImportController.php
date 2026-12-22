<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ImportRequest;
use App\Models\PunchImport;
use App\Services\Imports\PunchImporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class PunchImportController extends Controller
{
    public function __construct(private PunchImporter $importer) {}

    public function index(): JsonResponse
    {
        return response()->json(['data' => PunchImport::with('user')->latest('id')->limit(50)->get()->map(self::row(...))]);
    }

    /** What the file would do, without doing it. */
    public function preview(ImportRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->importer->preview($request->file('file'), $request->monthFirst())]);
    }

    public function store(ImportRequest $request): JsonResponse
    {
        $import = $this->importer->import($request->file('file'), $request->monthFirst(), $request->user());

        return response()->json(['data' => self::row($import->load('user'))], 201);
    }

    public function destroy(PunchImport $import): Response
    {
        $this->importer->undo($import);

        return response()->noContent();
    }

    private static function row(PunchImport $import): array
    {
        return [
            'id' => $import->id,
            'filename' => $import->filename,
            'added' => $import->added,
            'duplicates' => $import->duplicates,
            'skipped' => $import->skipped,
            'first_day' => $import->first_day->toDateString(),
            'last_day' => $import->last_day->toDateString(),
            'by' => $import->user->name,
            'created_at' => $import->created_at->toIso8601String(),
        ];
    }
}
