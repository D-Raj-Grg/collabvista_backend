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

class DisputeResolvedNotification extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public Collaboration $collaboration;

    public User $recipient;

    public string $recipientType; // 'creator' or 'brand'

    public float $payoutAmount;

    /**
     * Create a new message instance.
     */
    public function __construct(Collaboration $collaboration, User $recipient, string $recipientType, float $payoutAmount)
    {
        $this->collaboration = $collaboration;
        $this->recipient = $recipient;
        $this->recipientType = $recipientType;
        $this->payoutAmount = $payoutAmount;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Dispute Resolved - Collaboration #' . $this->collaboration->uuid,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'emails.dispute-resolved',
            with: [
                'collaboration'     => $this->collaboration,
                'recipient'         => $this->recipient,
                'recipientType'     => $this->recipientType,
                'payoutAmount'      => $this->payoutAmount,
                'resolutionType'    => $this->collaboration->resolution_type,
                'adminNotes'        => $this->collaboration->resolution_notes,
                'creatorPercentage' => $this->collaboration->creator_percentage,
                'brandPercentage'   => $this->collaboration->brand_percentage,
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
