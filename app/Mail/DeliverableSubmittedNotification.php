<?php

namespace App\Mail;

use App\Models\Collaboration;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DeliverableSubmittedNotification extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public Collaboration $collaboration
    ) {
        //
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Deliverable Submitted for Review - CollabVista',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.deliverable-submitted',
            with: [
                'collaboration' => $this->collaboration,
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
