<?php

use App\Models\Collaboration;
use App\Services\WebSocketListenerService;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('custom.{sessionId}', function ($user, $sessionId) {
    // Only allow authenticated users
    if (! $user) {
        return false;
    }

    // Store the user-session mapping for permission checks during broadcasting
    // This also prevents session hijacking by refusing to overwrite existing mappings
    $webSocketService = app(WebSocketListenerService::class);
    $connected = $webSocketService->connectUser($sessionId, $user->id);

    // Only allow connection if session is available or already owned by this user
    return $connected;
});

/*
|--------------------------------------------------------------------------
| CollabVista Real-time Channels
|--------------------------------------------------------------------------
*/

// Private channel for user notifications
Broadcast::channel('user.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});

// Private channel for collaboration messages
Broadcast::channel('collaboration.{collaborationId}', function ($user, $collaborationId) {
    $collaboration = Collaboration::find($collaborationId);

    if (! $collaboration) {
        return false;
    }

    // Check if user is the creator
    if ($user->user_type === 'CREATOR' && $collaboration->creator_id === $user->id) {
        return ['id' => $user->id, 'name' => $user->first_name.' '.$user->last_name];
    }

    // Check if user belongs to the brand organization
    if ($user->user_type === 'BRAND') {
        $organizationIds = $user->accessibleOrganizations()->pluck('id');
        if ($organizationIds->contains($collaboration->brand_id)) {
            return ['id' => $user->id, 'name' => $user->first_name.' '.$user->last_name];
        }
    }

    return false;
});

// Private channel for conversation messages (partner-based, works across all collaborations)
// Channel format: conversation.{userId1}-{userId2} where IDs are sorted numerically
Broadcast::channel('conversation.{ids}', function ($user, $ids) {
    // Parse the IDs from format "123-456"
    $userIds = explode('-', $ids);

    if (count($userIds) !== 2) {
        return false;
    }

    // Check if current user is one of the participants
    if (in_array($user->id, array_map('intval', $userIds))) {
        return ['id' => $user->id, 'name' => $user->first_name.' '.$user->last_name];
    }

    return false;
});
