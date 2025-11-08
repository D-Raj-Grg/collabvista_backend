<?php

use App\Http\Controllers\Api\V1\Admin\AdminAuditController;
use App\Http\Controllers\Api\V1\Admin\AdminCollaborationController;
use App\Http\Controllers\Api\V1\Admin\AdminFeatureController;
use App\Http\Controllers\Api\V1\Admin\AdminMetricsController;
use App\Http\Controllers\Api\V1\Admin\AdminModerationController;
use App\Http\Controllers\Api\V1\Admin\AdminPaymentController;
use App\Http\Controllers\Api\V1\Admin\AdminPlanController;
use App\Http\Controllers\Api\V1\Admin\AdminPlanLimitController;
use App\Http\Controllers\Api\V1\Admin\AdminUserActivityController;
use App\Http\Controllers\Api\V1\Admin\AdminUserController;
use App\Http\Controllers\Api\V1\Admin\AdminUserFinancialController;
use App\Http\Controllers\Api\V1\Admin\AdminUserHistoryController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin API Routes
|--------------------------------------------------------------------------
|
| Routes for admin platform (admin.collabvista.com)
| All routes require authentication + admin middleware + audit logging
|
*/

Route::middleware(['auth:sanctum', 'admin', 'App\Http\Middleware\RateLimitHeaders', 'App\Http\Middleware\LogAdminAction'])->group(function (): void {
    // User Management
    Route::middleware('throttle:api')->group(function (): void {
        Route::get('/users', [AdminUserController::class, 'index']);
        Route::get('/users/{uuid}', [AdminUserController::class, 'show']);
        Route::patch('/users/{uuid}', [AdminUserController::class, 'update']);
        Route::patch('/users/{uuid}/suspend', [AdminUserController::class, 'suspend']);
        Route::patch('/users/{uuid}/unsuspend', [AdminUserController::class, 'unsuspend']);
        Route::patch('/users/{uuid}/verify', [AdminUserController::class, 'verify']);
        Route::post('/users/{uuid}/send-password-reset', [AdminUserController::class, 'sendPasswordResetLink']);
        Route::post('/users/{uuid}/reset-password', [AdminUserController::class, 'resetPassword']);
        Route::delete('/users/{uuid}', [AdminUserController::class, 'destroy']);

        // User Financial Data
        Route::get('/users/{uuid}/financial-summary', [AdminUserFinancialController::class, 'financialSummary']);
        Route::get('/users/{uuid}/wallet-transactions', [AdminUserFinancialController::class, 'walletTransactions']);
        Route::get('/users/{uuid}/payout-requests', [AdminUserFinancialController::class, 'payoutRequests']);

        // User Activity Data
        Route::get('/users/{uuid}/collaboration-stats', [AdminUserActivityController::class, 'collaborationStats']);
        Route::get('/users/{uuid}/collaborations', [AdminUserActivityController::class, 'collaborations']);
        Route::get('/users/{uuid}/services', [AdminUserActivityController::class, 'services']);
        Route::get('/users/{uuid}/campaigns', [AdminUserActivityController::class, 'campaigns']);
        Route::get('/users/{uuid}/activity-timeline', [AdminUserActivityController::class, 'activityTimeline']);
        Route::get('/users/{uuid}/messages-overview', [AdminUserActivityController::class, 'messagesOverview']);

        // User History Data
        Route::get('/users/{uuid}/username-history', [AdminUserHistoryController::class, 'usernameHistory']);
        Route::get('/users/{uuid}/audit-logs', [AdminUserHistoryController::class, 'auditLogs']);
    });

    // Payment Management
    Route::middleware('throttle:api')->group(function (): void {
        Route::get('/payments', [AdminPaymentController::class, 'index']);
        Route::get('/payments/analytics', [AdminPaymentController::class, 'analytics']);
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
        Route::get('/collaborations/disputed', [AdminCollaborationController::class, 'disputed']);
        Route::get('/collaborations/{uuid}', [AdminCollaborationController::class, 'show']);
        Route::post('/collaborations/{uuid}/resolve', [AdminCollaborationController::class, 'resolve']);
        Route::post('/collaborations/{uuid}/cancel', [AdminCollaborationController::class, 'cancel']);

        // Dispute Enhancements
        Route::get('/collaborations/{uuid}/timeline', [AdminCollaborationController::class, 'timeline']);
        Route::post('/collaborations/{uuid}/evidence/upload', [AdminCollaborationController::class, 'uploadEvidence']);
        Route::get('/collaborations/{uuid}/evidence', [AdminCollaborationController::class, 'listEvidence']);
        Route::get('/collaborations/{uuid}/evidence/{evidenceUuid}/download', [AdminCollaborationController::class, 'downloadEvidence']);
        Route::get('/resolution-templates', [AdminCollaborationController::class, 'getResolutionTemplates']);
        Route::post('/collaborations/{uuid}/templates/{templateUuid}/apply', [AdminCollaborationController::class, 'applyTemplate']);
        Route::get('/disputes/analytics', [AdminCollaborationController::class, 'analytics']);
    });

    // Platform Metrics & Analytics
    Route::middleware('throttle:api')->group(function (): void {
        Route::get('/metrics/dashboard', [AdminMetricsController::class, 'dashboard']);
        Route::get('/metrics/users', [AdminMetricsController::class, 'users']);
        Route::get('/metrics/revenue', [AdminMetricsController::class, 'revenue']);
        Route::get('/metrics/collaborations', [AdminMetricsController::class, 'collaborations']);
        Route::get('/metrics/platform-health', [AdminMetricsController::class, 'platformHealth']);
        Route::get('/metrics/user-acquisition-funnel', [AdminMetricsController::class, 'userAcquisitionFunnel']);
        Route::get('/metrics/collaboration-funnel', [AdminMetricsController::class, 'collaborationFunnel']);
        Route::get('/metrics/top-creators', [AdminMetricsController::class, 'topCreators']);
        Route::get('/metrics/top-brands', [AdminMetricsController::class, 'topBrands']);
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

    // Content Moderation
    Route::middleware('throttle:api')->group(function (): void {
        Route::get('/reports', [AdminModerationController::class, 'index']);
        Route::get('/reports/{uuid}', [AdminModerationController::class, 'show']);
        Route::post('/reports/{uuid}/review', [AdminModerationController::class, 'review']);
        Route::post('/users/{uuid}/warn', [AdminModerationController::class, 'warnUser']);
        Route::get('/users/{uuid}/warnings', [AdminModerationController::class, 'userWarnings']);
        Route::get('/moderation/analytics', [AdminModerationController::class, 'analytics']);
    });

    // Audit Logs
    Route::middleware('throttle:api')->group(function (): void {
        Route::get('/audit-logs', [AdminAuditController::class, 'index']);
        Route::get('/audit-logs/{uuid}', [AdminAuditController::class, 'show']);
        Route::get('/users/{uuid}/audit-logs', [AdminAuditController::class, 'userActions']);
    });
});
