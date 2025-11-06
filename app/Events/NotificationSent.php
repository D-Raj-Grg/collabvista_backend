<?php

namespace App\Events;

use App\Models\Notification;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NotificationSent implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public Notification $notification
    ) {
        \Log::info('[NotificationSent Event] Constructor called', [
            'user_id' => $notification->user_id,
            'channel' => 'user.' . $notification->user_id,
            'event'   => 'notification.sent',
        ]);
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('user.' . $this->notification->user_id),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'notification.sent';
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'notification' => [
                'uuid'       => $this->notification->uuid,
                'type'       => $this->notification->type,
                'title'      => $this->notification->title,
                'message'    => $this->notification->message,
                'data'       => $this->notification->data,
                'action_url' => $this->notification->action_url,
                'is_read'    => $this->notification->is_read,
                'created_at' => $this->notification->created_at->toIso8601String(),
            ],
        ];
    }
}
