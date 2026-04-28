<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('review_project_id')->constrained('review_projects')->cascadeOnDelete();
            $table->string('merge_request_id')->nullable();
            $table->string('commit_sha')->nullable();
            $table->string('title')->nullable();
            $table->string('status')->default('completed');
            $table->json('payload');
            $table->json('findings');
            $table->json('ignored_paths')->nullable();
            $table->json('rules_applied')->nullable();
            $table->unsignedInteger('finding_count')->default(0);
            $table->text('summary');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_runs');
    }
};
