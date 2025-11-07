<?php

namespace App\Mail;

use App\Models\Collaboration;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CollaborationCompletedNotification extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public Collaboration $collaboration,
        public User $recipient
    ) {
        //
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Collaboration Completed - CollabVista',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.collaboration-completed',
            with: [
                'collaboration' => $this->collaboration,
                'recipient'     => $this->recipient,
                'creator'       => $this->collaboration->creator,
                'brand'         => $this->collaboration->brand,
                'service'       => $this->collaboration->service,
                'campaign'      => $this->collaboration->campaign,
                'actionUrl'     => env('FRONTEND_URL') . '/collaborations/' . $this->collaboration->uuid,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
