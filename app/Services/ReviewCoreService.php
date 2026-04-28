<?php

namespace App\Services;

use App\Models\ReviewProject;
use App\Models\ReviewRun;
use App\Review\ProjectSpecification;
use App\Review\ReviewFileChange;
use App\Review\ReviewFinding;
use App\Review\ReviewResult;
use Illuminate\Support\Str;

class ReviewCoreService
{
    public function __construct(
        private readonly ProjectSpecificationFactory $projectSpecificationFactory,
    ) {}

    public function review(array $payload): ReviewResult
    {
        $project = ReviewProject::query()->where('key', $payload['project_key'])->firstOrFail();
        $specification = $this->projectSpecificationFactory->fromModel($project);

        [$changes, $ignoredPaths] = $this->prepareChanges($specification, $payload['changes']);

        $findings = [];

        foreach ($changes as $change) {
            $findings = [...$findings, ...$this->analyzeChange($specification, $change)];
        }

        $rulesApplied = [
            ...$specification->rules,
            ...array_map(
                static fn (array $check): string => $check['name'],
                $specification->checks,
            ),
        ];

        $summary = sprintf(
            'Reviewed %d file(s) with the %s profile and found %d issue(s).',
            count($changes),
            $specification->name,
            count($findings),
        );

        $run = ReviewRun::query()->create([
            'review_project_id' => $project->id,
            'merge_request_id' => $payload['merge_request']['id'] ?? null,
            'commit_sha' => $payload['merge_request']['commit_sha'] ?? null,
            'title' => $payload['merge_request']['title'] ?? null,
            'status' => 'completed',
            'payload' => $payload,
            'findings' => array_map(
                static fn (ReviewFinding $finding): array => $finding->toArray(),
                $findings,
            ),
            'ignored_paths' => $ignoredPaths,
            'finding_count' => count($findings),
            'summary' => $summary,
            'rules_applied' => $rulesApplied,
        ]);

        return new ReviewResult(
            runId: $run->id,
            project: $specification,
            summary: $summary,
            ignoredPaths: $ignoredPaths,
            rulesApplied: $rulesApplied,
            findings: $findings,
        );
    }

    /**
     * @param  list<array{path:string,diff:string}>  $changes
     * @return array{0:list<ReviewFileChange>,1:list<string>}
     */
    private function prepareChanges(ProjectSpecification $specification, array $changes): array
    {
        $prepared = [];
        $ignoredPaths = [];

        foreach ($changes as $change) {
            if ($this->shouldIgnore($specification, $change['path'])) {
                $ignoredPaths[] = $change['path'];

                continue;
            }

            $prepared[] = new ReviewFileChange(
                path: $change['path'],
                diff: $change['diff'],
            );
        }

        return [$prepared, $ignoredPaths];
    }

    private function shouldIgnore(ProjectSpecification $specification, string $path): bool
    {
        foreach ($specification->ignorePatterns as $pattern) {
            if (Str::is($pattern, $path)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<ReviewFinding>
     */
    private function analyzeChange(ProjectSpecification $specification, ReviewFileChange $change): array
    {
        $findings = [];
        $lineNumber = 1;

        foreach (preg_split('/\R/', $change->diff) ?: [] as $line) {
            if (preg_match('/^@@ -\d+(?:,\d+)? \+(\d+)(?:,\d+)? @@/', $line, $matches) === 1) {
                $lineNumber = (int) $matches[1];

                continue;
            }

            if (str_starts_with($line, '+++') || str_starts_with($line, '---')) {
                continue;
            }

            if (str_starts_with($line, '-')) {
                continue;
            }

            if (! str_starts_with($line, '+')) {
                $lineNumber++;

                continue;
            }

            $content = substr($line, 1);

            foreach ($this->rulesFor($specification) as $rule) {
                if (! $this->matchesRule($rule, $content)) {
                    continue;
                }

                $findings[] = new ReviewFinding(
                    rule: $rule['name'],
                    file: $change->path,
                    line: $lineNumber,
                    severity: $rule['severity'],
                    message: $rule['message'],
                    suggestion: $rule['suggestion'] ?? null,
                );
            }

            $lineNumber++;
        }

        return $this->uniqueFindings($findings);
    }

    /**
     * @return list<array{name:string,severity:string,message:string,suggestion:?string,matcher:string,pattern:?string,needle:?string}>
     */
    private function rulesFor(ProjectSpecification $specification): array
    {
        return [
            ...$this->genericRules(),
            ...$this->stackRules($specification),
            ...$this->customRules($specification),
        ];
    }

    /**
     * @return list<array{name:string,severity:string,message:string,suggestion:?string,matcher:string,pattern:?string,needle:?string}>
     */
    private function genericRules(): array
    {
        return [
            [
                'name' => 'debug-artifacts',
                'severity' => 'medium',
                'message' => 'The diff adds a debug artifact that should not ship to production.',
                'suggestion' => 'Remove the debug call before merging.',
                'matcher' => 'regex',
                'pattern' => '/\b(dd|dump|var_dump)\s*\(/',
                'needle' => null,
            ],
            [
                'name' => 'todo-markers',
                'severity' => 'low',
                'message' => 'The diff adds a TODO/FIXME marker that should be tracked before merge.',
                'suggestion' => 'Turn the note into a tracked task or resolve it in this MR.',
                'matcher' => 'regex',
                'pattern' => '/\b(TODO|FIXME)\b/',
                'needle' => null,
            ],
            [
                'name' => 'hardcoded-secrets',
                'severity' => 'high',
                'message' => 'The diff appears to hardcode a secret-like value.',
                'suggestion' => 'Move secrets to environment variables or a secrets manager.',
                'matcher' => 'regex',
                'pattern' => '/\b(password|token|secret|api[_-]?key)\b\s*[:=]\s*[\'"][^\'"]+[\'"]/i',
                'needle' => null,
            ],
        ];
    }

    /**
     * @return list<array{name:string,severity:string,message:string,suggestion:?string,matcher:string,pattern:?string,needle:?string}>
     */
    private function stackRules(ProjectSpecification $specification): array
    {
        return match ($specification->stack) {
            'laravel' => [
                [
                    'name' => 'laravel-request-all',
                    'severity' => 'medium',
                    'message' => 'Using request()->all() or $request->all() can bypass tighter input selection.',
                    'suggestion' => 'Prefer validated(), safe(), or only() for explicit request data.',
                    'matcher' => 'regex',
                    'pattern' => '/(\$request|request\(\))->all\s*\(/',
                    'needle' => null,
                ],
                [
                    'name' => 'laravel-without-middleware',
                    'severity' => 'high',
                    'message' => 'Disabling middleware in application code can open security gaps.',
                    'suggestion' => 'Keep middleware enabled or scope the exception to tests only.',
                    'matcher' => 'needle',
                    'pattern' => null,
                    'needle' => 'withoutMiddleware(',
                ],
                [
                    'name' => 'laravel-db-raw',
                    'severity' => 'medium',
                    'message' => 'Raw SQL calls deserve an injection and escaping review.',
                    'suggestion' => 'Prefer parameterized queries or query builder helpers.',
                    'matcher' => 'regex',
                    'pattern' => '/(DB::raw|whereRaw|orWhereRaw)\s*\(/',
                    'needle' => null,
                ],
            ],
            'vue' => [
                [
                    'name' => 'vue-v-html',
                    'severity' => 'high',
                    'message' => 'v-html can introduce XSS if the content is not fully trusted.',
                    'suggestion' => 'Render sanitized content or avoid raw HTML rendering.',
                    'matcher' => 'needle',
                    'pattern' => null,
                    'needle' => 'v-html=',
                ],
                [
                    'name' => 'vue-console-log',
                    'severity' => 'low',
                    'message' => 'The diff adds a console.log that is usually better removed before merge.',
                    'suggestion' => 'Remove the log or switch to structured diagnostics if needed.',
                    'matcher' => 'needle',
                    'pattern' => null,
                    'needle' => 'console.log(',
                ],
                [
                    'name' => 'vue-inner-html',
                    'severity' => 'high',
                    'message' => 'Direct innerHTML usage can bypass Vue escaping and create XSS issues.',
                    'suggestion' => 'Use reactive bindings and sanitize untrusted content.',
                    'matcher' => 'needle',
                    'pattern' => null,
                    'needle' => 'innerHTML =',
                ],
            ],
            default => [],
        };
    }

    /**
     * @return list<array{name:string,severity:string,message:string,suggestion:?string,matcher:string,pattern:?string,needle:?string}>
     */
    private function customRules(ProjectSpecification $specification): array
    {
        return array_map(
            static fn (array $check): array => [
                'name' => $check['name'],
                'severity' => $check['severity'],
                'message' => $check['message'],
                'suggestion' => $check['suggestion'] ?? null,
                'matcher' => 'needle',
                'pattern' => null,
                'needle' => $check['needle'],
            ],
            $specification->checks,
        );
    }

    /**
     * @param  array{name:string,severity:string,message:string,suggestion:?string,matcher:string,pattern:?string,needle:?string}  $rule
     */
    private function matchesRule(array $rule, string $content): bool
    {
        if ($rule['matcher'] === 'needle') {
            return $rule['needle'] !== null && str_contains($content, $rule['needle']);
        }

        return $rule['pattern'] !== null && preg_match($rule['pattern'], $content) === 1;
    }

    /**
     * @param  list<ReviewFinding>  $findings
     * @return list<ReviewFinding>
     */
    private function uniqueFindings(array $findings): array
    {
        $unique = [];
        $seen = [];

        foreach ($findings as $finding) {
            $key = implode('|', [
                $finding->rule,
                $finding->file,
                $finding->line,
                $finding->message,
            ]);

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $unique[] = $finding;
        }

        return $unique;
    }
}
