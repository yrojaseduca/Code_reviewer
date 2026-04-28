<?php

namespace App\Services;

use App\Models\ReviewProject;
use App\Review\ProjectSpecification;

class ProjectSpecificationFactory
{
    public function fromModel(ReviewProject $project): ProjectSpecification
    {
        return new ProjectSpecification(
            id: $project->id,
            key: $project->key,
            name: $project->name,
            stack: strtolower($project->stack),
            framework: $project->framework,
            provider: $project->provider,
            repository: $project->repository,
            ignorePatterns: $project->ignore_patterns ?? [],
            rules: $project->rules ?? [],
            checks: $project->checks ?? [],
            metadata: $project->metadata ?? [],
        );
    }
}
