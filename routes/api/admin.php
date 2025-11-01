<?php

use App\Http\Controllers\Api\V1\Admin\AdminCollaborationController;
use App\Http\Controllers\Api\V1\Admin\AdminFeatureController;
use App\Http\Controllers\Api\V1\Admin\AdminMetricsController;
use App\Http\Controllers\Api\V1\Admin\AdminPaymentController;
use App\Http\Controllers\Api\V1\Admin\AdminPlanController;
use App\Http\Controllers\Api\V1\Admin\AdminPlanLimitController;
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

    // Plan Management
    Route::middleware('throttle:api')->group(function (): void {
        Route::get('/plans', [AdminPlanController::class, 'index']);
        Route::get('/plans/{uuid}', [AdminPlanController::class, 'show']);
        Route::post('/plans', [AdminPlanController::class, 'store']);
        Route::patch('/plans/{uuid}', [AdminPlanController::class, 'update']);
        Route::delete('/plans/{uuid}', [AdminPlanController::class, 'destroy']);
        Route::post('/plans/{uuid}/activate', [AdminPlanController::class, 'activate']);
        Route::post('/plans/{uuid}/deactivate', [AdminPlanController::class, 'deactivate']);
        Route::post('/plans/{uuid}/duplicate', [AdminPlanController::class, 'duplicate']);
    });

    // Feature Management
    Route::middleware('throttle:api')->group(function (): void {
        Route::get('/features', [AdminFeatureController::class, 'index']);
        Route::get('/features/{id}', [AdminFeatureController::class, 'show']);
        Route::post('/features', [AdminFeatureController::class, 'store']);
        Route::patch('/features/{id}', [AdminFeatureController::class, 'update']);
        Route::delete('/features/{id}', [AdminFeatureController::class, 'destroy']);
        Route::post('/features/{id}/activate', [AdminFeatureController::class, 'activate']);
        Route::post('/features/{id}/deactivate', [AdminFeatureController::class, 'deactivate']);
        Route::post('/features/reorder', [AdminFeatureController::class, 'reorder']);
    });

    // Plan Limit Management
    Route::middleware('throttle:api')->group(function (): void {
        Route::get('/plans/{uuid}/limits', [AdminPlanLimitController::class, 'index']);
        Route::post('/plans/{uuid}/limits', [AdminPlanLimitController::class, 'store']);
        Route::patch('/plans/{uuid}/limits', [AdminPlanLimitController::class, 'bulkUpdate']);
        Route::delete('/plans/{uuid}/limits/{feature}', [AdminPlanLimitController::class, 'destroy']);
        Route::post('/plans/{uuid}/limits/copy', [AdminPlanLimitController::class, 'copy']);
        Route::get('/plans/limits/compare', [AdminPlanLimitController::class, 'compare']);
    });
});
