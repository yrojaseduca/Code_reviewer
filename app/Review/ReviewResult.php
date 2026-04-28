<?php

namespace App\Review;

readonly class ReviewResult
{
    /**
     * @param  list<string>  $ignoredPaths
     * @param  list<string>  $rulesApplied
     * @param  list<ReviewFinding>  $findings
     */
    public function __construct(
        public int $runId,
        public ProjectSpecification $project,
        public string $summary,
        public array $ignoredPaths,
        public array $rulesApplied,
        public array $findings,
    ) {}

    public function toArray(): array
    {
        return [
            'run_id' => $this->runId,
            'project' => [
                'key' => $this->project->key,
                'name' => $this->project->name,
                'stack' => $this->project->stack,
                'framework' => $this->project->framework,
                'provider' => $this->project->provider,
                'repository' => $this->project->repository,
            ],
            'summary' => $this->summary,
            'ignored_paths' => $this->ignoredPaths,
            'rules_applied' => $this->rulesApplied,
            'finding_count' => count($this->findings),
            'findings' => array_map(
                static fn (ReviewFinding $finding): array => $finding->toArray(),
                $this->findings,
            ),
        ];
    }
}
