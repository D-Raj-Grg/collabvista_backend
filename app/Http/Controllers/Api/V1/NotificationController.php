<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseApiController;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Notifications
 *
 * APIs for managing user notifications.
 */
class NotificationController extends BaseApiController
{
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Get user notifications.
     *
     * List all notifications for the authenticated user.
     *
     * @queryParam unread_only boolean Filter to show only unread notifications. Example: true
     * @queryParam per_page int Number of notifications per page (default: 20). Example: 10
     *
     * @response 200 {
     *   "success": true,
     *   "data": {
     *     "current_page": 1,
     *     "data": [
     *       {
     *         "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *         "type": "collaboration_request",
     *         "title": "New Collaboration Request",
     *         "message": "You have received a new collaboration request from Brand XYZ",
     *         "data": {},
     *         "action_url": "/collaborations/550e8400-e29b-41d4-a716-446655440000",
     *         "is_read": false,
     *         "read_at": null,
     *         "created_at": "2025-10-20T10:00:00.000000Z"
     *       }
     *     ],
     *     "per_page": 20,
     *     "total": 15
     *   }
     * }
     */
    public function index(Request $request): JsonResponse
    {
        $unreadOnly = $request->has('unread_only') ? filter_var($request->unread_only, FILTER_VALIDATE_BOOLEAN) : null;
        $perPage = $request->input('per_page', 20);

        $notifications = $this->notificationService->getUserNotifications(
            $request->user(),
            $perPage,
            $unreadOnly
        );

        return $this->successResponse($notifications);
    }

    /**
     * Get unread notification count.
     *
     * Get the count of unread notifications for the authenticated user.
     *
     * @response 200 {
     *   "success": true,
     *   "data": {
     *     "unread_count": 5
     *   }
     * }
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $count = $this->notificationService->getUnreadCount($request->user());

        return $this->successResponse(['unread_count' => $count]);
    }

    /**
     * Mark notification as read.
     *
     * Mark a specific notification as read.
     *
     * @urlParam uuid string required Notification UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Notification marked as read"
     * }
     */
    public function markAsRead(string $uuid, Request $request): JsonResponse
    {
        $this->notificationService->markAsRead($uuid, $request->user());

        return $this->successResponse(null, 'Notification marked as read');
    }

    /**
     * Mark all notifications as read.
     *
     * Mark all unread notifications as read for the authenticated user.
     *
     * @response 200 {
     *   "success": true,
     *   "message": "All notifications marked as read",
     *   "data": {
     *     "marked_count": 5
     *   }
     * }
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $markedCount = $this->notificationService->markAllAsRead($request->user());

        return $this->successResponse(
            ['marked_count' => $markedCount],
            'All notifications marked as read'
        );
    }

    /**
     * Delete notification.
     *
     * Delete a specific notification.
     *
     * @urlParam uuid string required Notification UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Notification deleted successfully"
     * }
     */
    public function destroy(string $uuid, Request $request): JsonResponse
    {
        $this->notificationService->delete($uuid, $request->user());

        return $this->successResponse(null, 'Notification deleted successfully');
    }
}
