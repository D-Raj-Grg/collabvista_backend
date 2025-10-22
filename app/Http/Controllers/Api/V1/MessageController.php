<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\MessageSent;
use App\Http\Controllers\Api\BaseApiController;
use App\Models\Collaboration;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * @group Messages
 *
 * APIs for real-time messaging between creators and brands within collaborations.
 * Supports text messages, attachments, and read receipts.
 */
class MessageController extends BaseApiController
{
    /**
     * Get conversation messages
     *
     * Retrieve all messages for a specific collaboration.
     *
     * @urlParam uuid string required Collaboration UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @queryParam since string optional Only fetch messages after this timestamp (ISO 8601). Example: 2025-10-19T10:30:00Z
     *
     * @response 200 {
     *   "success": true,
     *   "data": [{
     *     "uuid": "msg-550e8400-e29b-41d4-a716-446655440000",
     *     "message": "Hello! I've uploaded the first draft",
     *     "attachments": ["uploads/collaborations/123/messages/file.pdf"],
     *     "read_at": null,
     *     "sender": {"uuid": "user-123", "name": "John Doe"},
     *     "created_at": "2025-10-19T10:30:00.000000Z"
     *   }]
     * }
     */
    public function index(string $uuid, Request $request): JsonResponse
    {
        $user = $request->user();

        // Get collaboration and verify access
        $collaboration = Collaboration::where('uuid', $uuid)->firstOrFail();

        // Authorization check
        $authorized = false;
        if ($user->user_type === 'CREATOR' && $collaboration->creator_id === $user->id) {
            $authorized = true;
        } elseif ($user->user_type === 'BRAND') {
            $organizationIds = $user->accessibleOrganizations()->pluck('organizations.id');
            if ($organizationIds->contains($collaboration->brand_id)) {
                $authorized = true;
            }
        }

        if (! $authorized) {
            return $this->forbiddenResponse('You do not have access to this conversation');
        }

        $query = Message::where('collaboration_id', $collaboration->id)
            ->with(['sender', 'receiver']);

        // If 'since' parameter provided, only fetch newer messages (for polling)
        if ($request->filled('since')) {
            $query->where('created_at', '>', $request->since);
        }

        $messages = $query->orderBy('created_at', 'asc')
            ->paginate(50);

        // Mark received messages as read
        Message::where('collaboration_id', $collaboration->id)
            ->where('receiver_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return $this->successResponse($messages);
    }

    /**
     * Send message
     *
     * Send a new message in a collaboration conversation.
     *
     * @urlParam uuid string required Collaboration UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @bodyParam message string required Message text (max 2000 chars). Example: I've reviewed the deliverables, looks great!
     * @bodyParam attachments array optional Array of file paths from upload API. Example: ["uploads/collaborations/123/messages/file.pdf"]
     *
     * @response 201 {
     *   "success": true,
     *   "message": "Message sent successfully",
     *   "data": {
     *     "uuid": "msg-550e8400-e29b-41d4-a716-446655440000",
     *     "message": "I've reviewed the deliverables",
     *     "attachments": [],
     *     "sender": {"uuid": "user-123", "name": "John Doe"},
     *     "created_at": "2025-10-19T10:30:00.000000Z"
     *   }
     * }
     */
    public function store(string $uuid, Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'message' => 'required|string|max:2000',
            'attachments' => 'nullable|array|max:5',
            'attachments.*' => 'string',
        ]);

        // Get collaboration and verify access
        $collaboration = Collaboration::where('uuid', $uuid)->firstOrFail();

        // Authorization check
        $authorized = false;
        $receiverId = null;

        if ($user->user_type === 'CREATOR' && $collaboration->creator_id === $user->id) {
            $authorized = true;
            // Creator sending to brand - receiver is brand owner/admin
            $receiverId = $collaboration->brand->owner_id;
        } elseif ($user->user_type === 'BRAND') {
            $organizationIds = $user->accessibleOrganizations()->pluck('organizations.id');
            if ($organizationIds->contains($collaboration->brand_id)) {
                $authorized = true;
                // Brand sending to creator
                $receiverId = $collaboration->creator_id;
            }
        }

        if (! $authorized) {
            return $this->forbiddenResponse('You do not have access to this conversation');
        }

        return DB::transaction(function () use ($collaboration, $user, $receiverId, $validated) {
            $message = Message::create([
                'collaboration_id' => $collaboration->id,
                'sender_id' => $user->id,
                'receiver_id' => $receiverId,
                'message' => $validated['message'],
                'attachments' => $validated['attachments'] ?? null,
            ]);

            $message->load(['sender', 'receiver']);

            // Broadcast real-time message event via Reverb
            broadcast(new MessageSent($message))->toOthers();

            // TODO: Send notification to receiver (email + in-app)

            return $this->createdResponse($message, 'Message sent successfully');
        });
    }

    /**
     * Mark message as read
     *
     * Manually mark a specific message as read.
     *
     * @urlParam uuid string required Message UUID. Example: msg-550e8400-e29b-41d4-a716-446655440000
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Message marked as read",
     *   "data": null
     * }
     */
    public function markAsRead(string $uuid): JsonResponse
    {
        $user = request()->user();

        $message = Message::where('uuid', $uuid)->firstOrFail();

        // Only receiver can mark as read
        if ($message->receiver_id !== $user->id) {
            return $this->forbiddenResponse('You can only mark your own received messages as read');
        }

        $message->markAsRead();

        return $this->successResponse(null, 'Message marked as read');
    }

    /**
     * List all conversations
     *
     * Get a list of all collaborations with their latest message and unread count.
     * Grouped by collaboration for easy conversation navigation.
     *
     * @response 200 {
     *   "success": true,
     *   "data": [{
     *     "collaboration": {
     *       "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *       "brief": "Create 3 TikTok videos",
     *       "status": "IN_PROGRESS",
     *       "creator": {"name": "John Doe"},
     *       "brand": {"name": "ACME Corp"}
     *     },
     *     "latest_message": {
     *       "message": "Sounds good!",
     *       "created_at": "2025-10-19T10:30:00.000000Z"
     *     },
     *     "unread_count": 2
     *   }]
     * }
     */
    public function conversations(Request $request): JsonResponse
    {
        $user = $request->user();

        // Get all collaborations the user is part of
        $query = Collaboration::query();

        if ($user->user_type === 'CREATOR') {
            $query->where('creator_id', $user->id);
        } elseif ($user->user_type === 'BRAND') {
            $organizationIds = $user->accessibleOrganizations()->pluck('organizations.id');
            $query->whereIn('brand_id', $organizationIds);
        }

        $collaborations = $query->with(['creator', 'brand', 'campaign'])
            // Show all collaborations (including those without messages yet)
            ->get();

        $conversations = $collaborations->map(function ($collaboration) use ($user) {
            // Get latest message
            $latestMessage = Message::where('collaboration_id', $collaboration->id)
                ->orderBy('created_at', 'desc')
                ->first();

            // Get unread count
            $unreadCount = Message::where('collaboration_id', $collaboration->id)
                ->where('receiver_id', $user->id)
                ->whereNull('read_at')
                ->count();

            return [
                'collaboration' => [
                    'uuid' => $collaboration->uuid,
                    'brief' => $collaboration->brief,
                    'status' => $collaboration->status,
                    'creator' => [
                        'uuid' => $collaboration->creator->uuid,
                        'name' => $collaboration->creator->name,
                    ],
                    'brand' => [
                        'uuid' => $collaboration->brand->uuid,
                        'name' => $collaboration->brand->name,
                    ],
                ],
                'latest_message' => $latestMessage ? [
                    'message' => $latestMessage->message,
                    'sender_name' => $latestMessage->sender->name,
                    'created_at' => $latestMessage->created_at,
                ] : null,
                'unread_count' => $unreadCount,
            ];
        });

        // Sort by latest message timestamp (most recent first)
        $sorted = $conversations->sortByDesc(function ($conversation) {
            return $conversation['latest_message']['created_at'] ?? null;
        })->values();

        return $this->successResponse($sorted);
    }
}
