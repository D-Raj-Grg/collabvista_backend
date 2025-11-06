<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\ConversationStatusChanged;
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
     * Get conversation messages.
     *
     * Retrieve ALL messages between the brand-creator pair across all their collaborations.
     * Uses any collaboration UUID to identify the partner, then fetches all messages.
     *
     * @urlParam uuid string required Collaboration UUID (used to identify partner). Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @queryParam since string optional Only fetch messages after this timestamp (ISO 8601). Example: 2025-10-19T10:30:00Z
     *
     * @response 200 {
     *   "success": true,
     *   "data": [{
     *     "uuid": "msg-550e8400-e29b-41d4-a716-446655440000",
     *     "message": "Hello! I've uploaded the first draft",
     *     "is_system": false,
     *     "attachments": ["uploads/collaborations/123/messages/file.pdf"],
     *     "read_at": null,
     *     "sender": {"uuid": "user-123", "name": "John Doe"},
     *     "collaboration": {"uuid": "collab-123", "brief": "..."},
     *     "created_at": "2025-10-19T10:30:00.000000Z"
     *   }]
     * }
     */
    public function index(string $uuid, Request $request): JsonResponse
    {
        $user = $request->user();

        // Get collaboration and verify access
        $collaboration = Collaboration::where('uuid', $uuid)
            ->with(['creator', 'brand.owner'])
            ->firstOrFail();

        // Authorization check & identify partner
        $authorized = false;
        $partnerId = null;

        if ($user->user_type === 'CREATOR' && $collaboration->creator_id === $user->id) {
            $authorized = true;
            $partnerId = $collaboration->brand_id;
        } elseif ($user->user_type === 'BRAND') {
            $organizationIds = $user->accessibleOrganizations()->pluck('organizations.id');
            if ($organizationIds->contains($collaboration->brand_id)) {
                $authorized = true;
                $partnerId = $collaboration->creator_id;
            }
        }

        if (!$authorized) {
            return $this->forbiddenResponse('You do not have access to this conversation');
        }

        // Get ALL collaborations with this partner
        $collaborationQuery = Collaboration::query();

        if ($user->user_type === 'CREATOR') {
            // Creator viewing: get all collaborations between this creator and the brand
            $collaborationQuery->where('creator_id', $user->id)
                ->where('brand_id', $partnerId);
        } else {
            // Brand viewing: get all collaborations between any accessible brand orgs and this creator
            $organizationIds = $user->accessibleOrganizations()->pluck('organizations.id');
            $collaborationQuery->whereIn('brand_id', $organizationIds)
                ->where('creator_id', $partnerId);
        }

        $allCollaborationIds = $collaborationQuery->pluck('id')->toArray();

        // Fetch ALL messages from all collaborations with this partner
        $query = Message::whereIn('collaboration_id', $allCollaborationIds)
            ->with(['sender', 'receiver', 'collaboration']);

        // If 'since' parameter provided, only fetch newer messages (for polling)
        if ($request->filled('since')) {
            $query->where('created_at', '>', $request->since);
        }

        $messages = $query->orderBy('created_at', 'asc')
            ->paginate(50);

        // Mark received messages as read (across all collaborations)
        Message::whereIn('collaboration_id', $allCollaborationIds)
            ->where('receiver_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return $this->successResponse($messages);
    }

    /**
     * Send message.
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
            'message'       => 'required|string|max:2000',
            'attachments'   => 'nullable|array|max:5',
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

        if (!$authorized) {
            return $this->forbiddenResponse('You do not have access to this conversation');
        }

        // Check if conversation allows new messages
        if (!$collaboration->canSendMessages()) {
            return $this->forbiddenResponse(
                'Cannot send messages. Conversation is ' .
                strtolower($collaboration->conversation_status) .
                '. Please reopen the conversation first.'
            );
        }

        return DB::transaction(function () use ($collaboration, $user, $receiverId, $validated) {
            $message = Message::create([
                'collaboration_id' => $collaboration->id,
                'sender_id'        => $user->id,
                'receiver_id'      => $receiverId,
                'message'          => $validated['message'],
                'attachments'      => $validated['attachments'] ?? null,
            ]);

            $message->load(['sender', 'receiver', 'collaboration']);

            // Calculate channel name for debugging
            $ids = [$message->sender_id, $message->receiver_id];
            sort($ids);
            $channelName = 'conversation.' . implode('-', $ids);

            \Log::info('[MessageController] Broadcasting message', [
                'message_id'         => $message->id,
                'sender_id'          => $message->sender_id,
                'sender_type'        => $user->user_type,
                'receiver_id'        => $message->receiver_id,
                'channel'            => $channelName,
                'event'              => 'MessageSent',
                'collaboration_uuid' => $collaboration->uuid,
            ]);

            // Broadcast real-time message event via Reverb
            broadcast(new MessageSent($message))->toOthers();

            // TODO: Send notification to receiver (email + in-app)

            return $this->createdResponse($message, 'Message sent successfully');
        });
    }

    /**
     * Mark message as read.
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
     * List all conversations.
     *
     * Get a list of all conversations grouped by brand-creator pair.
     * Each conversation includes messages from ALL collaborations between the same partners.
     *
     * @response 200 {
     *   "success": true,
     *   "data": [{
     *     "uuid": "partner-conversation-uuid",
     *     "partner": {"uuid": "user-123", "name": "John Doe", "avatar": "..."},
     *     "latest_collaboration": {
     *       "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *       "brief": "Create 3 TikTok videos",
     *       "status": "IN_PROGRESS",
     *       "campaign": {"title": "Summer Campaign"}
     *     },
     *     "collaborations_count": 3,
     *     "latest_message": {
     *       "message": "Sounds good!",
     *       "is_system": false,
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

        $collaborations = $query->with(['creator', 'brand.owner', 'campaign'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Group collaborations by partner (brand-creator pair)
        $conversationsMap = [];

        foreach ($collaborations as $collaboration) {
            // Determine the partner (the other person in the conversation)
            // IMPORTANT: For brands, we need the OWNER user, not the organization
            $partner = $user->user_type === 'CREATOR'
                ? $collaboration->brand->owner  // Get brand owner user
                : $collaboration->creator;

            $partnerId = $partner->id;

            // Initialize conversation for this partner if not exists
            if (!isset($conversationsMap[$partnerId])) {
                $conversationsMap[$partnerId] = [
                    'partner'        => $partner,
                    'collaborations' => [],
                ];
            }

            // Add this collaboration to the partner's conversation
            $conversationsMap[$partnerId]['collaborations'][] = $collaboration;
        }

        // Build the response for each conversation
        $conversations = collect($conversationsMap)->map(function ($data) use ($user) {
            $partner = $data['partner'];
            $collaborations = collect($data['collaborations']);

            // Get most recent collaboration
            $latestCollaboration = $collaborations->first();

            // Get all collaboration IDs for this partner
            $collaborationIds = $collaborations->pluck('id')->toArray();

            // Get latest message across all collaborations with this partner
            $latestMessage = Message::whereIn('collaboration_id', $collaborationIds)
                ->orderBy('created_at', 'desc')
                ->first();

            // Get unread count across all collaborations with this partner
            $unreadCount = Message::whereIn('collaboration_id', $collaborationIds)
                ->where('receiver_id', $user->id)
                ->whereNull('read_at')
                ->count();

            // Create a unique conversation UUID based on the pair
            // Use consistent ordering to ensure same UUID regardless of who's viewing
            $ids = [$user->id, $partner->id];
            sort($ids);
            $conversationUuid = 'conv-' . md5(implode('-', $ids));

            return [
                'uuid'    => $conversationUuid,
                'partner' => [
                    'id'     => $partner->id,
                    'uuid'   => $partner->uuid,
                    'name'   => $partner->name,
                    'avatar' => $partner->profile_image ?? $partner->logo ?? null,
                ],
                'latest_collaboration' => [
                    'uuid'                => $latestCollaboration->uuid,
                    'brief'               => $latestCollaboration->brief,
                    'status'              => $latestCollaboration->status,
                    'conversation_status' => $latestCollaboration->conversation_status ?? 'ACTIVE',
                    'can_send_messages'   => $latestCollaboration->canSendMessages(),
                    'campaign'            => $latestCollaboration->campaign ? [
                        'title' => $latestCollaboration->campaign->title,
                    ] : null,
                ],
                'collaborations_count' => $collaborations->count(),
                'latest_message'       => $latestMessage ? [
                    'message'    => $latestMessage->message,
                    'is_system'  => $latestMessage->is_system,
                    'created_at' => $latestMessage->created_at,
                ] : null,
                'unread_count' => $unreadCount,
                // Keep these for frontend compatibility
                'creator' => $user->user_type === 'CREATOR' ? [
                    'uuid' => $user->uuid,
                    'name' => $user->name,
                ] : $partner->uuid,
                'brand' => $user->user_type === 'BRAND' ? $partner : [
                    'uuid' => $partner->uuid,
                    'name' => $partner->name,
                    'logo' => $partner->logo ?? null,
                ],
            ];
        });

        // Sort by latest message timestamp (most recent first)
        $sorted = $conversations->sortByDesc(function ($conversation) {
            return $conversation['latest_message']['created_at'] ?? null;
        })->values();

        return $this->successResponse($sorted);
    }

    /**
     * Update conversation status.
     *
     * Change the status of a conversation (ACTIVE, COMPLETED, ARCHIVED).
     * Either creator or brand can change status.
     *
     * @urlParam uuid string required Collaboration UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @bodyParam status string required New conversation status (ACTIVE, COMPLETED, ARCHIVED). Example: COMPLETED
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Conversation status updated",
     *   "data": {
     *     "conversation_status": "COMPLETED",
     *     "conversation_status_changed_at": "2025-11-01T10:30:00.000000Z",
     *     "conversation_status_changed_by": {
     *       "uuid": "user-123",
     *       "name": "John Doe"
     *     }
     *   }
     * }
     */
    public function updateConversationStatus(string $uuid, Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'status' => 'required|string|in:ACTIVE,COMPLETED,ARCHIVED',
        ]);

        // Get collaboration and verify access
        $collaboration = Collaboration::where('uuid', $uuid)
            ->with(['creator', 'brand.owner'])
            ->firstOrFail();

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

        if (!$authorized) {
            return $this->forbiddenResponse('You do not have access to this collaboration');
        }

        return DB::transaction(function () use ($collaboration, $user, $validated) {
            $success = $collaboration->updateConversationStatus($validated['status'], $user);

            if (!$success) {
                return $this->errorResponse('Invalid conversation status', 400);
            }

            // Broadcast status change event for real-time update
            broadcast(new ConversationStatusChanged($collaboration))->toOthers();

            return $this->successResponse([
                'conversation_status'            => $collaboration->conversation_status,
                'conversation_status_changed_at' => $collaboration->conversation_status_changed_at,
                'conversation_status_changed_by' => [
                    'uuid' => $user->uuid,
                    'name' => $user->name,
                ],
            ], 'Conversation status updated');
        });
    }

    /**
     * Mark conversation as read.
     *
     * Mark all messages from partner as read.
     *
     * @urlParam uuid string required Collaboration UUID (used to identify partner). Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Conversation marked as read"
     * }
     */
    public function markConversationAsRead(string $uuid, Request $request): JsonResponse
    {
        $user = $request->user();

        // Get collaboration to identify partner
        $collaboration = Collaboration::where('uuid', $uuid)
            ->with(['creator', 'brand'])
            ->firstOrFail();

        // Authorization check & identify partner
        $authorized = false;
        $partnerId = null;

        if ($user->user_type === 'CREATOR' && $collaboration->creator_id === $user->id) {
            $authorized = true;
            $partnerId = $collaboration->brand_id;
        } elseif ($user->user_type === 'BRAND') {
            $organizationIds = $user->accessibleOrganizations()->pluck('organizations.id');
            if ($organizationIds->contains($collaboration->brand_id)) {
                $authorized = true;
                $partnerId = $collaboration->creator_id;
            }
        }

        if (!$authorized) {
            return $this->forbiddenResponse('You do not have access to this conversation');
        }

        // Get ALL collaborations with this partner
        $collaborationQuery = Collaboration::query();

        if ($user->user_type === 'CREATOR') {
            $collaborationQuery->where('creator_id', $user->id)
                ->where('brand_id', $partnerId);
        } else {
            $organizationIds = $user->accessibleOrganizations()->pluck('organizations.id');
            $collaborationQuery->whereIn('brand_id', $organizationIds)
                ->where('creator_id', $partnerId);
        }

        $allCollaborationIds = $collaborationQuery->pluck('id')->toArray();

        // Mark all unread messages as read
        Message::whereIn('collaboration_id', $allCollaborationIds)
            ->where('receiver_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return $this->successResponse(null, 'Conversation marked as read');
    }
}
