<?php

use App\Http\Controllers\Api\V1\Admin\AdminCollaborationController;
use App\Http\Controllers\Api\V1\Admin\AdminMetricsController;
use App\Http\Controllers\Api\V1\Admin\AdminPaymentController;
use App\Http\Controllers\Api\V1\Admin\AdminUserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin API Routes
|--------------------------------------------------------------------------
|
| Routes for admin platform (admin.collabvista.com)
| All routes require authentication + admin middleware
|
*/

Route::middleware(['auth:sanctum', 'admin', 'App\Http\Middleware\RateLimitHeaders'])->group(function (): void {

    // User Management
    Route::middleware('throttle:api')->group(function (): void {
        Route::get('/users', [AdminUserController::class, 'index']);
        Route::get('/users/{uuid}', [AdminUserController::class, 'show']);
        Route::patch('/users/{uuid}/suspend', [AdminUserController::class, 'suspend']);
        Route::patch('/users/{uuid}/unsuspend', [AdminUserController::class, 'unsuspend']);
        Route::patch('/users/{uuid}/verify', [AdminUserController::class, 'verify']);
        Route::delete('/users/{uuid}', [AdminUserController::class, 'destroy']);
    });

    // Payment Management
    Route::middleware('throttle:api')->group(function (): void {
        Route::get('/payments', [AdminPaymentController::class, 'index']);
        Route::get('/payments/{uuid}', [AdminPaymentController::class, 'show']);
        Route::post('/payments/{uuid}/refund', [AdminPaymentController::class, 'refund']);

        // Payout Management
        Route::get('/payouts', [AdminPaymentController::class, 'payouts']);
        Route::get('/payouts/{uuid}', [AdminPaymentController::class, 'showPayout']);
        Route::post('/payouts/{uuid}/approve', [AdminPaymentController::class, 'approvePayout']);
        Route::post('/payouts/{uuid}/reject', [AdminPaymentController::class, 'rejectPayout']);
        Route::post('/payouts/{uuid}/process', [AdminPaymentController::class, 'processPayout']);
    });

    // Collaboration Management & Dispute Resolution
    Route::middleware('throttle:api')->group(function (): void {
        Route::get('/collaborations', [AdminCollaborationController::class, 'index']);
        Route::get('/collaborations/{uuid}', [AdminCollaborationController::class, 'show']);
        Route::get('/collaborations/disputed', [AdminCollaborationController::class, 'disputed']);
        Route::post('/collaborations/{uuid}/resolve', [AdminCollaborationController::class, 'resolve']);
        Route::post('/collaborations/{uuid}/cancel', [AdminCollaborationController::class, 'cancel']);
    });

    // Platform Metrics & Analytics
    Route::middleware('throttle:api')->group(function (): void {
        Route::get('/metrics/dashboard', [AdminMetricsController::class, 'dashboard']);
        Route::get('/metrics/users', [AdminMetricsController::class, 'users']);
        Route::get('/metrics/revenue', [AdminMetricsController::class, 'revenue']);
        Route::get('/metrics/collaborations', [AdminMetricsController::class, 'collaborations']);
        Route::get('/metrics/platform-health', [AdminMetricsController::class, 'platformHealth']);
    });
});
