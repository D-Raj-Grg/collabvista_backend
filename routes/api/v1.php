<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookmarkController;
use App\Http\Controllers\Api\V1\BrandController;
use App\Http\Controllers\Api\V1\CampaignController;
use App\Http\Controllers\Api\V1\CollaborationController;
use App\Http\Controllers\Api\V1\CreatorController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\EmailVerificationController;
use App\Http\Controllers\Api\V1\GoogleAuthController;
use App\Http\Controllers\Api\V1\InvitationController;
use App\Http\Controllers\Api\V1\MessageController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\OrganizationController;
use App\Http\Controllers\Api\V1\OrganizationWalletController;
use App\Http\Controllers\Api\V1\PasswordResetController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\PayoutController;
use App\Http\Controllers\Api\V1\PlanController;
use App\Http\Controllers\Api\V1\ServiceController;
use App\Http\Controllers\Api\V1\UploadController;
use App\Http\Controllers\Api\V1\UsernameController;
use App\Http\Controllers\Api\V1\UserPreferencesController;
use App\Http\Controllers\Api\V1\UserSessionController;
use App\Http\Controllers\Api\V1\WaitlistController;
use App\Http\Controllers\Api\V1\WalletController;
use App\Http\Controllers\Api\V1\WebSocketController;
use App\Http\Controllers\Api\V1\WorkspaceController;
use App\Http\Controllers\Api\V1\WorkspaceSettingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API V1 Routes with Comprehensive Rate Limiting
|--------------------------------------------------------------------------
*/

// Apply rate limit headers middleware to all API routes
Route::middleware(['App\Http\Middleware\RateLimitHeaders'])->group(function (): void {
    // Public routes with rate limiting
    Route::middleware('throttle:auth')->group(function (): void {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login'])->name('login');

        // Username availability check (public, rate limited)
        Route::post('/username/check-availability', [UsernameController::class, 'checkAvailability']);

        // Google OAuth routes
        Route::get('/google/redirect', [GoogleAuthController::class, 'redirect']);
        Route::get('/google/callback', [GoogleAuthController::class, 'callback']);
        Route::post('/google/exchange', [GoogleAuthController::class, 'exchange']);
    });

    // Password reset routes with stricter rate limiting
    Route::middleware('throttle:password-reset')->group(function (): void {
        Route::post('/password/forgot', [PasswordResetController::class, 'forgotPassword']);
        Route::post('/password/verify-token', [PasswordResetController::class, 'verifyToken']);
        Route::post('/password/reset', [PasswordResetController::class, 'resetPassword']);
    });

    // Email verification routes
    Route::middleware('throttle:auth')->group(function (): void {
        Route::post('/email/verify', [EmailVerificationController::class, 'verify']);
    });

    // Wait list routes (public)
    Route::middleware('throttle:auth')->group(function (): void {
        Route::post('/waitlist/join', [WaitlistController::class, 'join']);
    });

    // Health check
    Route::get('/health', function () {
        return response()->json([
            'status'    => 'ok',
            'version'   => 'v1',
            'timestamp' => now()->toIso8601String(),
        ]);
    });

    // Public invitation endpoints (no auth required)
    Route::middleware(['uuid.validate:token', 'throttle:invitations'])->group(function (): void {
        Route::get('/invitations/{token}/preview', [InvitationController::class, 'preview']);
        Route::get('/invitations/{token}/check-status', [InvitationController::class, 'checkStatus']);
    });

    // Public plans endpoint
    Route::middleware('throttle:api')->group(function (): void {
        Route::get('/plans', [PlanController::class, 'index']);
    });

    // Public creator discovery endpoints
    Route::middleware('throttle:api')->group(function (): void {
        Route::get('/creators', [CreatorController::class, 'index']); // Search/filter creators
        Route::get('/creators/{identifier}', [CreatorController::class, 'showPublic']); // Public creator profile
        Route::get('/creators/{identifier}/reviews', [CreatorController::class, 'getReviews']); // Public creator reviews
        Route::get('/brands/{identifier}', [BrandController::class, 'showPublic']); // Public brand profile
        Route::get('/brands/{identifier}/reviews', [BrandController::class, 'getReviews']); // Public brand reviews
    });

    // Public payment endpoints (support guest checkout)
    Route::middleware('throttle:api')->group(function (): void {
        Route::post('/payments/initiate', [PaymentController::class, 'initiate']);
        Route::get('/payments/{payment:uuid}/verify', [PaymentController::class, 'verify']);
    });

    // Protected routes
    Route::middleware(['auth:sanctum'])->group(function (): void {
        // Protected payment routes
        Route::middleware('throttle:api')->group(function (): void {
            Route::get('/payments/{payment:uuid}/status', [PaymentController::class, 'status']);
            Route::get('/payments/history', [PaymentController::class, 'history']);
            Route::post('/payments/{payment:uuid}/refund', [PaymentController::class, 'refund']); // Admin only
        });

        // General API rate limit for basic operations
        Route::middleware('throttle:api')->group(function (): void {
            // Authentication
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/user', [AuthController::class, 'user']);
            Route::put('/user', [AuthController::class, 'update']);
            Route::get('/me', [AuthController::class, 'me']);

            // Email verification
            Route::post('/email/resend', [EmailVerificationController::class, 'resend']);
            Route::get('/email/verification-status', [EmailVerificationController::class, 'status']);

            // Dashboard
            Route::get('/dashboard', [DashboardController::class, 'index']);

            // User session management
            Route::middleware('uuid.validate:organization')->post('/user/current-organization/{organization:uuid}', [UserSessionController::class, 'setCurrentOrganization']);
            Route::middleware('uuid.validate:workspace')->post('/user/current-workspace/{workspace:uuid}', [UserSessionController::class, 'setCurrentWorkspace']);
            Route::post('/user/clear-session', [UserSessionController::class, 'clearSession']);

            // Username management (authenticated)
            Route::get('/user/username/change-info', [UsernameController::class, 'getChangeInfo']);
            Route::get('/user/username/history', [UsernameController::class, 'getHistory']);
            Route::put('/user/username', [UsernameController::class, 'update']);

            // User preferences (authenticated)
            Route::get('/user/preferences/notifications', [UserPreferencesController::class, 'getNotificationPreferences']);
            Route::put('/user/preferences/notifications', [UserPreferencesController::class, 'updateNotificationPreferences']);

            // WebSocket listener management (authenticated)
            Route::post('/websocket/connect', [WebSocketController::class, 'connect']);
            Route::post('/websocket/disconnect', [WebSocketController::class, 'disconnect']);

            // Creator Profile Management (authenticated creators only)
            Route::get('/creator/profile', [CreatorController::class, 'show']);
            Route::post('/creator/profile', [CreatorController::class, 'store']);

            // Brand Profile Management (authenticated brands only)
            Route::get('/brand/profile', [BrandController::class, 'show']);
            Route::post('/brand/profile', [BrandController::class, 'store']);

            // File Upload (authenticated users only)
            Route::post('/upload/image', [UploadController::class, 'uploadImage']);
            Route::post('/upload/document', [UploadController::class, 'uploadDocument']);
            Route::post('/upload/video', [UploadController::class, 'uploadVideo']);
            Route::delete('/upload/file', [UploadController::class, 'deleteFile']);

            // Wallet (Legacy - user wallets, kept for backward compatibility)
            Route::get('/wallet/balance', [WalletController::class, 'getBalance']);
            Route::get('/wallet/transactions', [WalletController::class, 'getTransactions']);
            Route::get('/wallet/statistics', [WalletController::class, 'getStatistics']);

            // Organization Wallet (Both Creator & Brand organizations)
            Route::get('/organization-wallet/balance', [OrganizationWalletController::class, 'balance']);
            Route::get('/organization-wallet/transactions', [OrganizationWalletController::class, 'transactions']);
            Route::get('/organization-wallet/statistics', [OrganizationWalletController::class, 'statistics']);

            // Payouts (Both Creator & Brand organizations)
            Route::get('/payouts', [PayoutController::class, 'index']);
            Route::post('/payouts/request', [PayoutController::class, 'store']);
            Route::get('/payouts/{uuid}', [PayoutController::class, 'show']);
            Route::post('/payouts/{uuid}/cancel', [PayoutController::class, 'cancel']);

            // Creator Bookmarks (Brand only)
            Route::get('/bookmarks', [BookmarkController::class, 'index']);
            Route::post('/bookmarks', [BookmarkController::class, 'store']);
            Route::delete('/bookmarks/{creatorUuid}', [BookmarkController::class, 'destroy']);
            Route::get('/bookmarks/{creatorUuid}/check', [BookmarkController::class, 'check']);

            // Notifications (All authenticated users)
            Route::get('/notifications', [NotificationController::class, 'index']);
            Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
            Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead']);
            Route::patch('/notifications/{uuid}/mark-read', [NotificationController::class, 'markAsRead']);
            Route::delete('/notifications/{uuid}', [NotificationController::class, 'destroy']);

            // Collaborations - List and view (no context required, filtered by user)
            Route::get('/collaborations', [CollaborationController::class, 'index']);
            Route::get('/collaborations/{uuid}', [CollaborationController::class, 'show']);
        });

        // Organizations
        Route::middleware(['throttle:api'])->group(function (): void {
            Route::get('/organizations', [OrganizationController::class, 'index']);  // List all accessible organizations
            Route::post('/organization', [OrganizationController::class, 'store']); // Create new organization
        });

        // Current Organization operations (context-based)
        Route::middleware(['context:organization', 'throttle:api'])->group(function (): void {
            Route::get('/organization', [OrganizationController::class, 'show']);
            Route::put('/organization', [OrganizationController::class, 'update']);
            Route::delete('/organization', [OrganizationController::class, 'destroy']);
            Route::post('/organization/transfer-ownership', [OrganizationController::class, 'transferOwnership']);
            Route::get('/organization/stats', [OrganizationController::class, 'stats']);

            // Organization members
            Route::get('/organization/members', [OrganizationController::class, 'members']);
            Route::delete('/organization/members/{user:uuid}', [OrganizationController::class, 'removeMember']);
            Route::patch('/organization/members/{user:uuid}/role', [OrganizationController::class, 'changeMemberRole']);

            // Workspaces within current organization
            Route::get('/organization/workspaces', [WorkspaceController::class, 'index']); // List workspaces in current org
            Route::post('/organization/workspace', [WorkspaceController::class, 'store']); // Create workspace in current org

            // Direct workspace operations by UUID
            Route::put('/workspaces/{workspace:uuid}', [WorkspaceController::class, 'updateByUuid']);

            // Organization invitations (using current organization context)
            Route::middleware('throttle:invitations')->group(function (): void {
                Route::get('/invitations', [InvitationController::class, 'index']);
                Route::post('/invitations', [InvitationController::class, 'store']);
            });
        });

        // Current Workspace operations (context-based)
        Route::middleware(['context:workspace', 'throttle:api'])->group(function (): void {
            Route::get('/workspace', [WorkspaceController::class, 'show']);
            Route::put('/workspace', [WorkspaceController::class, 'update']);
            Route::delete('/workspace', [WorkspaceController::class, 'destroy']);
            Route::post('/workspace/duplicate', [WorkspaceController::class, 'duplicate']);
            Route::post('/workspace/transfer-ownership', [WorkspaceController::class, 'transferOwnership']);

            // Workspace members
            Route::get('/workspace/members', [WorkspaceController::class, 'members']);
            Route::post('/workspace/members', [WorkspaceController::class, 'addMember']);
            Route::delete('/workspace/members/{user}', [WorkspaceController::class, 'removeMember']);
            Route::patch('/workspace/members/{user}/role', [WorkspaceController::class, 'changeRole']);

            // Services (Creator only)
            Route::get('/services', [ServiceController::class, 'index']);
            Route::post('/services', [ServiceController::class, 'store']);
            Route::get('/services/{uuid}', [ServiceController::class, 'show']);
            Route::patch('/services/{uuid}', [ServiceController::class, 'update']);
            Route::delete('/services/{uuid}', [ServiceController::class, 'destroy']);
            Route::patch('/services/{uuid}/toggle', [ServiceController::class, 'toggle']);

            // Campaigns (Brand only)
            Route::get('/campaigns', [CampaignController::class, 'index']);
            Route::post('/campaigns', [CampaignController::class, 'store']);
            Route::get('/campaigns/{uuid}', [CampaignController::class, 'show']);
            Route::patch('/campaigns/{uuid}', [CampaignController::class, 'update']);
            Route::delete('/campaigns/{uuid}', [CampaignController::class, 'destroy']);
            Route::patch('/campaigns/{uuid}/status', [CampaignController::class, 'updateStatus']);

            // Collaborations (Both creators and brands) - Actions require workspace
            Route::post('/collaborations', [CollaborationController::class, 'store']); // Brand creates request
            Route::post('/collaborations/{uuid}/accept', [CollaborationController::class, 'accept']); // Creator accepts
            Route::post('/collaborations/{uuid}/decline', [CollaborationController::class, 'decline']); // Creator declines
            Route::post('/collaborations/{uuid}/counter-offer', [CollaborationController::class, 'counterOffer']); // Creator counter-offers
            Route::post('/collaborations/{uuid}/cancel', [CollaborationController::class, 'cancel']); // Either party cancels
            Route::post('/collaborations/{uuid}/deliverables', [CollaborationController::class, 'uploadDeliverable']); // Creator uploads
            Route::post('/collaborations/{uuid}/approve', [CollaborationController::class, 'approveDeliverable']); // Brand approves
            Route::post('/collaborations/{uuid}/request-revision', [CollaborationController::class, 'requestRevision']); // Brand requests revision
            Route::post('/collaborations/{uuid}/rate', [CollaborationController::class, 'rate']); // Both parties rate
            Route::post('/collaborations/{uuid}/release-payment', [CollaborationController::class, 'releasePayment']); // Brand releases payment
            Route::get('/collaborations/{uuid}/payment-breakdown', [CollaborationController::class, 'getPaymentBreakdown']); // Both parties view breakdown
            Route::post('/collaborations/{uuid}/payment/initiate', [CollaborationController::class, 'initiatePayment']); // Brand initiates escrow payment
            Route::get('/collaborations/{uuid}/payment/verify', [CollaborationController::class, 'verifyPayment']); // Verify escrow payment

            // Messages (Both creators and brands)
            Route::get('/conversations', [MessageController::class, 'conversations']); // List all conversations
            Route::get('/collaborations/{uuid}/messages', [MessageController::class, 'index']); // Get conversation messages
            Route::post('/collaborations/{uuid}/messages', [MessageController::class, 'store']); // Send message
            Route::patch('/messages/{uuid}', [MessageController::class, 'update']); // Edit message (1-minute window)
            Route::patch('/messages/{uuid}/read', [MessageController::class, 'markAsRead']); // Mark single message as read
            Route::patch('/collaborations/{uuid}/conversation-status', [MessageController::class, 'updateConversationStatus']); // Update conversation status
            Route::patch('/conversations/{uuid}/mark-as-read', [MessageController::class, 'markConversationAsRead']); // Mark conversation as read
            Route::post('/messages/{uuid}/reactions', [MessageController::class, 'addReaction']); // Add emoji reaction
            Route::delete('/messages/{uuid}/reactions/{emoji}', [MessageController::class, 'removeReaction']); // Remove emoji reaction
        });

        // Workspace Settings
        Route::middleware('throttle:workspace-settings')->group(function (): void {
            Route::get('/workspace/settings', [WorkspaceSettingController::class, 'show']);
            Route::put('/workspace/settings', [WorkspaceSettingController::class, 'update']);
        });

        // Wait list management (admin)
        Route::middleware('throttle:api')->group(function (): void {
            Route::get('/waitlist', [WaitlistController::class, 'index']);
            Route::get('/waitlist/stats', [WaitlistController::class, 'stats']);
            Route::get('/waitlist/export', [WaitlistController::class, 'export']);
            Route::patch('/waitlist/status', [WaitlistController::class, 'updateStatus']);
            Route::delete('/waitlist', [WaitlistController::class, 'destroy']);
        });

        // Invitations
        Route::middleware('throttle:invitations')->group(function (): void {
            Route::get('/invitations/received', [InvitationController::class, 'received']);
            Route::get('/invitations/{invitation:uuid}', [InvitationController::class, 'show']);
            Route::delete('/invitations/{invitation:uuid}', [InvitationController::class, 'destroy']);
            Route::post('/invitations/{invitation:token}/accept', [InvitationController::class, 'accept']);
            Route::post('/invitations/{invitation:token}/decline', [InvitationController::class, 'decline']);
            Route::post('/invitations/{invitation:uuid}/resend', [InvitationController::class, 'resend']);
        });
    });
});
