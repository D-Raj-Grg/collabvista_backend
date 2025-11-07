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
     * Recalculate rating averages when ratings are added.
     */
    public function updated(Collaboration $collaboration): void
    {
        // Check if status was changed to ACCEPTED
        if ($collaboration->isDirty('status') && $collaboration->status === 'ACCEPTED') {
            $this->createSystemMessage($collaboration);
        }

        // Recalculate creator rating average when creator_rating is added/updated
        if ($collaboration->isDirty('creator_rating') && $collaboration->creator_rating !== null) {
            $this->recalculateCreatorRating($collaboration);
        }

        // Recalculate brand rating average when brand_rating is added/updated
        if ($collaboration->isDirty('brand_rating') && $collaboration->brand_rating !== null) {
            $this->recalculateBrandRating($collaboration);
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
     * Recalculate creator's average rating and total reviews.
     */
    protected function recalculateCreatorRating(Collaboration $collaboration): void
    {
        $creator = $collaboration->creator;

        if (!$creator || !$creator->creatorProfile) {
            return;
        }

        // Get all completed collaborations where creator was rated
        $ratings = Collaboration::where('creator_id', $creator->id)
            ->where('status', 'COMPLETED')
            ->whereNotNull('creator_rating')
            ->pluck('creator_rating');

        if ($ratings->count() > 0) {
            $averageRating = round((float) $ratings->avg(), 2);
            $totalReviews = $ratings->count();

            $creator->creatorProfile()->update([
                'rating_avg'    => $averageRating,
                'total_reviews' => $totalReviews,
            ]);
        }
    }

    /**
     * Recalculate brand's average rating and total reviews.
     */
    protected function recalculateBrandRating(Collaboration $collaboration): void
    {
        $brandOrganization = $collaboration->brand;

        if (!$brandOrganization || !$brandOrganization->brandProfile) {
            return;
        }

        // Get all completed collaborations where brand was rated
        $ratings = Collaboration::where('brand_id', $brandOrganization->id)
            ->where('status', 'COMPLETED')
            ->whereNotNull('brand_rating')
            ->pluck('brand_rating');

        if ($ratings->count() > 0) {
            $averageRating = round((float) $ratings->avg(), 2);
            $totalReviews = $ratings->count();

            $brandOrganization->brandProfile()->update([
                'rating_avg'    => $averageRating,
                'total_reviews' => $totalReviews,
            ]);
        }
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
