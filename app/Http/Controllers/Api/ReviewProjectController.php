<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReviewProject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewProjectController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'key' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'stack' => ['required', 'string', 'max:100'],
            'framework' => ['nullable', 'string', 'max:100'],
            'provider' => ['nullable', 'string', 'max:100'],
            'repository' => ['nullable', 'string', 'max:255'],
            'ignore_patterns' => ['sometimes', 'array'],
            'ignore_patterns.*' => ['string'],
            'rules' => ['sometimes', 'array'],
            'rules.*' => ['string'],
            'checks' => ['sometimes', 'array'],
            'checks.*.name' => ['required_with:checks', 'string', 'max:100'],
            'checks.*.needle' => ['required_with:checks', 'string'],
            'checks.*.severity' => ['required_with:checks', 'in:low,medium,high'],
            'checks.*.message' => ['required_with:checks', 'string'],
            'checks.*.suggestion' => ['nullable', 'string'],
            'metadata' => ['sometimes', 'array'],
        ]);

        $project = ReviewProject::query()->updateOrCreate(
            ['key' => $validated['key']],
            [
                'name' => $validated['name'],
                'stack' => $validated['stack'],
                'framework' => $validated['framework'] ?? null,
                'provider' => $validated['provider'] ?? null,
                'repository' => $validated['repository'] ?? null,
                'ignore_patterns' => $validated['ignore_patterns'] ?? [],
                'rules' => $validated['rules'] ?? [],
                'checks' => $validated['checks'] ?? [],
                'metadata' => $validated['metadata'] ?? [],
            ],
        );

        return response()->json([
            'data' => $this->serializeProject($project),
        ], $project->wasRecentlyCreated ? 201 : 200);
    }

    public function show(string $projectKey): JsonResponse
    {
        $project = ReviewProject::query()->where('key', $projectKey)->firstOrFail();

        return response()->json([
            'data' => $this->serializeProject($project),
        ]);
    }

    private function serializeProject(ReviewProject $project): array
    {
        return [
            'key' => $project->key,
            'name' => $project->name,
            'stack' => $project->stack,
            'framework' => $project->framework,
            'provider' => $project->provider,
            'repository' => $project->repository,
            'ignore_patterns' => $project->ignore_patterns ?? [],
            'rules' => $project->rules ?? [],
            'checks' => $project->checks ?? [],
            'metadata' => $project->metadata ?? [],
        ];
    }
}
