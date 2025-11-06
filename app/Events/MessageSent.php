<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public Message $message
    ) {
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        // Use partner-based channel (brand-creator pair) instead of collaboration-specific
        // This allows messages from all collaborations between the same partners to share a channel
        $ids = [$this->message->sender_id, $this->message->receiver_id];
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
        return 'MessageSent';
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'message' => [
                'id'          => $this->message->id,
                'uuid'        => $this->message->uuid,
                'sender_id'   => $this->message->sender_id,
                'receiver_id' => $this->message->receiver_id,
                'is_system'   => $this->message->is_system,
                'message'     => $this->message->message,
                'attachments' => $this->message->attachments,
                'read_at'     => $this->message->read_at,
                'created_at'  => $this->message->created_at->toIso8601String(),
                'sender'      => $this->message->sender ? [
                    'uuid'          => $this->message->sender->uuid,
                    'name'          => $this->message->sender->name,
                    'first_name'    => $this->message->sender->first_name,
                    'last_name'     => $this->message->sender->last_name,
                    'profile_image' => $this->message->sender->profile_image,
                ] : null,
                'collaboration' => [
                    'uuid'  => $this->message->collaboration->uuid,
                    'brief' => $this->message->collaboration->brief,
                ],
            ],
        ];
    }
}
