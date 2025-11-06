<?php

namespace App\Observers;

use App\Events\MessageSent;
use App\Models\Collaboration;
use App\Models\Message;

class CollaborationObserver
{
    /**
     * Handle the Collaboration "created" event.
     */
    public function created(Collaboration $collaboration): void
    {
        //
    }

    /**
     * Handle the Collaboration "updated" event.
     *
     * Create a system message when collaboration status changes to ACCEPTED.
     */
    public function updated(Collaboration $collaboration): void
    {
        // Check if status was changed to ACCEPTED
        if ($collaboration->isDirty('status') && $collaboration->status === 'ACCEPTED') {
            $this->createSystemMessage($collaboration);
        }
    }

    /**
     * Create a system message for new collaboration.
     */
    protected function createSystemMessage(Collaboration $collaboration): void
    {
        $collaboration->load(['campaign']);

        $campaignTitle = $collaboration->campaign?->title ?? 'Direct Collaboration';

        $message = Message::create([
            'collaboration_id' => $collaboration->id,
            'sender_id'        => null,
            'receiver_id'      => null,
            'is_system'        => true,
            'message'          => "🤝 New Collaboration Started: {$campaignTitle}",
            'attachments'      => null,
        ]);

        $message->load('collaboration');

        // Broadcast the system message
        broadcast(new MessageSent($message));
    }

    /**
     * Handle the Collaboration "deleted" event.
     */
    public function deleted(Collaboration $collaboration): void
    {
        //
    }

    /**
     * Handle the Collaboration "restored" event.
     */
    public function restored(Collaboration $collaboration): void
    {
        //
    }

    /**
     * Handle the Collaboration "force deleted" event.
     */
    public function forceDeleted(Collaboration $collaboration): void
    {
        //
    }
}
