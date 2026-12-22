<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Policy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** The rules of the company. Everybody reads them, HR writes them. */
class PolicyController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => Policy::orderBy('title')->get()->map(self::row(...))]);
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json(['data' => self::row(Policy::create($this->data($request)))], 201);
    }

    public function update(Request $request, Policy $policy): JsonResponse
    {
        $policy->update($this->data($request));

        return response()->json(['data' => self::row($policy)]);
    }

    public function destroy(Policy $policy): Response
    {
        $policy->delete();

        return response()->noContent();
    }

    private function data(Request $request): array
    {
        return $request->validate(['title' => ['required', 'string', 'max:255'], 'body' => ['required', 'string', 'max:20000']], [], ['title' => __('messages.policies.title')]);
    }

    private static function row(Policy $policy): array
    {
        return $policy->only(['id', 'title', 'body']) + ['updated_at' => $policy->updated_at->toIso8601String()];
    }
}
