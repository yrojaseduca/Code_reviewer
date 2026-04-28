<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewExecutionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_reviews_a_laravel_project_with_stack_and_custom_rules(): void
    {
        $this->postJson('/api/projects', [
            'key' => 'laravel-api',
            'name' => 'Laravel API',
            'stack' => 'laravel',
            'framework' => 'laravel',
            'ignore_patterns' => ['vendor/**'],
            'rules' => ['Revisar validaciones y middleware'],
            'checks' => [
                [
                    'name' => 'http-without-verifying',
                    'needle' => 'Http::withoutVerifying(',
                    'severity' => 'high',
                    'message' => 'TLS verification should stay enabled.',
                    'suggestion' => 'Use trusted certificates instead of disabling verification.',
                ],
            ],
        ])->assertCreated();

        $this->postJson('/api/reviews', [
            'project_key' => 'laravel-api',
            'merge_request' => [
                'id' => '42',
                'title' => 'Add user import endpoint',
                'commit_sha' => 'abc123',
            ],
            'changes' => [
                [
                    'path' => 'app/Http/Controllers/UserImportController.php',
                    'diff' => <<<'DIFF'
@@ -10,2 +10,4 @@
+$payload = $request->all();
+Http::withoutVerifying()->post($url, $payload);
+dd($payload);
DIFF,
                ],
                [
                    'path' => 'vendor/package/file.php',
                    'diff' => <<<'DIFF'
@@ -1,0 +1,1 @@
+$request->all();
DIFF,
                ],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('data.project.key', 'laravel-api')
            ->assertJsonPath('data.finding_count', 3)
            ->assertJsonPath('data.ignored_paths.0', 'vendor/package/file.php')
            ->assertJsonPath('data.findings.0.rule', 'laravel-request-all')
            ->assertJsonPath('data.findings.1.rule', 'http-without-verifying')
            ->assertJsonPath('data.findings.2.rule', 'debug-artifacts');
    }

    public function test_it_reviews_a_vue_project_with_vue_specific_rules(): void
    {
        $this->postJson('/api/projects', [
            'key' => 'vue-dashboard',
            'name' => 'Vue Dashboard',
            'stack' => 'vue',
            'framework' => 'vue3',
            'ignore_patterns' => ['dist/**'],
            'rules' => ['Revisar XSS y cambios reactivos'],
            'checks' => [
                [
                    'name' => 'window-location-assign',
                    'needle' => 'window.location =',
                    'severity' => 'medium',
                    'message' => 'Prefer router navigation inside the SPA.',
                    'suggestion' => 'Use router.push when the navigation stays inside the app.',
                ],
            ],
        ])->assertCreated();

        $this->postJson('/api/reviews', [
            'project_key' => 'vue-dashboard',
            'merge_request' => [
                'title' => 'Render announcement HTML',
            ],
            'changes' => [
                [
                    'path' => 'src/components/AnnouncementCard.vue',
                    'diff' => <<<'DIFF'
@@ -3,0 +3,4 @@
+<div v-html="announcement.html"></div>
+console.log(announcement);
+window.location = '/legacy';
DIFF,
                ],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('data.project.stack', 'vue')
            ->assertJsonPath('data.finding_count', 3)
            ->assertJsonPath('data.findings.0.rule', 'vue-v-html')
            ->assertJsonPath('data.findings.1.rule', 'vue-console-log')
            ->assertJsonPath('data.findings.2.rule', 'window-location-assign');
    }
}
