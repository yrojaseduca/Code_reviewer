<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ReviewCoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, ReviewCoreService $reviewCoreService): JsonResponse
    {
        $validated = $request->validate([
            'project_key' => ['required', 'string', 'max:100'],
            'merge_request.id' => ['nullable', 'string', 'max:100'],
            'merge_request.title' => ['nullable', 'string', 'max:255'],
            'merge_request.description' => ['nullable', 'string'],
            'merge_request.commit_sha' => ['nullable', 'string', 'max:100'],
            'changes' => ['required', 'array', 'min:1'],
            'changes.*.path' => ['required', 'string'],
            'changes.*.diff' => ['required', 'string'],
        ]);

        $result = $reviewCoreService->review($validated);

        return response()->json([
            'data' => $result->toArray(),
        ]);
    }
}
