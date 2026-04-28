<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_projects', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            $table->string('stack');
            $table->string('framework')->nullable();
            $table->string('provider')->nullable();
            $table->string('repository')->nullable();
            $table->json('ignore_patterns')->nullable();
            $table->json('rules')->nullable();
            $table->json('checks')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_projects');
    }
};
