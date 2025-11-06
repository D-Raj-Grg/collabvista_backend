<?php

namespace App\Events;

use App\Models\Collaboration;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ConversationStatusChanged implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public Collaboration $collaboration
    ) {
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        // Broadcast to both creator and brand using partner-based channel
        $ids = [$this->collaboration->creator_id, $this->collaboration->brand->owner_id];
        sort($ids);
        $channelName = 'conversation.' . implode('-', $ids);

        return [
            new PrivateChannel($channelName),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'ConversationStatusChanged';
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'collaboration_uuid'  => $this->collaboration->uuid,
            'conversation_status' => $this->collaboration->conversation_status,
            'changed_at'          => $this->collaboration->conversation_status_changed_at?->toIso8601String(),
            'changed_by'          => $this->collaboration->conversationStatusChanger ? [
                'id'   => $this->collaboration->conversationStatusChanger->id,
                'uuid' => $this->collaboration->conversationStatusChanger->uuid,
                'name' => $this->collaboration->conversationStatusChanger->name,
            ] : null,
        ];
    }
}
