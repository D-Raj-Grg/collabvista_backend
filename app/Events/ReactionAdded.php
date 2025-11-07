<?php

namespace App\Events;

use App\Models\MessageReaction;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ReactionAdded implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public MessageReaction $reaction
    ) {
        // Eager load relationships
        $this->reaction->load('message', 'user');
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        // Use same channel pattern as MessageSent (partner-based)
        $message = $this->reaction->message;
        $ids = [$message->sender_id, $message->receiver_id];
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
        return 'ReactionAdded';
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'message_uuid' => $this->reaction->message->uuid,
            'reaction'     => [
                'emoji' => $this->reaction->emoji,
                'user'  => [
                    'id'     => $this->reaction->user->id,
                    'name'   => $this->reaction->user->name,
                    'avatar' => $this->reaction->user->profile_image,
                ],
                'created_at' => $this->reaction->created_at?->toIso8601String(),
            ],
        ];
    }
}
