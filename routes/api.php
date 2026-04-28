<?php

use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\ReviewProjectController;
use Illuminate\Support\Facades\Route;

Route::prefix('projects')->group(function (): void {
    Route::post('/', [ReviewProjectController::class, 'store']);
    Route::get('/{projectKey}', [ReviewProjectController::class, 'show']);
});

Route::post('/reviews', [ReviewController::class, 'store']);
