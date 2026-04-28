<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewProjectApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_registers_and_returns_a_project_specification(): void
    {
        $payload = [
            'key' => 'laravel-api',
            'name' => 'Laravel API',
            'stack' => 'laravel',
            'framework' => 'laravel',
            'provider' => 'gitlab',
            'repository' => 'acme/laravel-api',
            'ignore_patterns' => ['vendor/**', 'storage/**'],
            'rules' => ['Revisar validaciones de request'],
            'checks' => [
                [
                    'name' => 'http-without-verifying',
                    'needle' => 'Http::withoutVerifying(',
                    'severity' => 'high',
                    'message' => 'TLS should stay enabled.',
                    'suggestion' => 'Remove the exception or isolate it.',
                ],
            ],
            'metadata' => [
                'team' => 'backend-platform',
            ],
        ];

        $this->postJson('/api/projects', $payload)
            ->assertCreated()
            ->assertJsonPath('data.key', 'laravel-api')
            ->assertJsonPath('data.stack', 'laravel')
            ->assertJsonPath('data.checks.0.name', 'http-without-verifying');

        $this->getJson('/api/projects/laravel-api')
            ->assertOk()
            ->assertJsonPath('data.repository', 'acme/laravel-api')
            ->assertJsonPath('data.metadata.team', 'backend-platform');
    }
}
