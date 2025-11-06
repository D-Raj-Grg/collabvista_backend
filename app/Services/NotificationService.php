<?php

namespace App\Services;

use App\Events\NotificationSent;
use App\Models\Notification;
use App\Models\User;

class NotificationService
{
    /**
     * Create a notification for a user.
     */
    public function create(
        User $user,
        string $type,
        string $title,
        string $message,
        ?array $data = null,
        ?string $actionUrl = null
    ): Notification {
        $notification = Notification::create([
            'user_id'    => $user->id,
            'type'       => $type,
            'title'      => $title,
            'message'    => $message,
            'data'       => $data,
            'action_url' => $actionUrl,
        ]);

        // Broadcast real-time notification event via Reverb
        \Log::info('[NotificationService] Broadcasting notification', [
            'user_id' => $user->id,
            'type'    => $type,
            'title'   => $title,
            'channel' => 'user.' . $user->id,
        ]);

        broadcast(new NotificationSent($notification));

        return $notification;
    }

    /**
     * Send collaboration request notification to creator or brand.
     */
    public function notifyCollaborationRequest(User $user, array $collaborationData): Notification
    {
        // Determine if this is a confirmation notification for brand or request notification for creator
        $isConfirmation = $collaborationData['is_confirmation'] ?? false;

        if ($isConfirmation) {
            // Notification for brand user (confirmation)
            $title = 'Collaboration Request Sent';
            $message = "Your collaboration request has been sent to {$collaborationData['creator_name']}";
        } else {
            // Notification for creator (new request)
            $title = 'New Collaboration Request';
            $message = "You have received a new collaboration request from {$collaborationData['brand_name']}";
        }

        return $this->create(
            user: $user,
            type: 'collaboration_request',
            title: $title,
            message: $message,
            data: $collaborationData,
            actionUrl: "/collaborations/{$collaborationData['uuid']}"
        );
    }

    /**
     * Send collaboration accepted notification to brand or creator.
     */
    public function notifyCollaborationAccepted(User $user, array $collaborationData): Notification
    {
        // Determine if this is a confirmation notification for creator or notification for brand
        $isConfirmation = $collaborationData['is_confirmation'] ?? false;

        if ($isConfirmation) {
            // Notification for creator (confirmation)
            $title = 'Collaboration Accepted';
            $message = "You accepted the collaboration request from {$collaborationData['brand_name']}";
        } else {
            // Notification for brand (new acceptance)
            $title = 'Collaboration Accepted';
            $message = "Your collaboration request has been accepted by {$collaborationData['creator_name']}";
        }

        return $this->create(
            user: $user,
            type: 'collaboration_accepted',
            title: $title,
            message: $message,
            data: $collaborationData,
            actionUrl: "/collaborations/{$collaborationData['uuid']}"
        );
    }

    /**
     * Send payment received notification to creator.
     */
    public function notifyPaymentReceived(User $creator, array $paymentData): Notification
    {
        return $this->create(
            user: $creator,
            type: 'payment_received',
            title: 'Payment Received',
            message: "NPR {$paymentData['amount']} has been added to your wallet",
            data: $paymentData,
            actionUrl: '/wallet'
        );
    }

    /**
     * Send deliverable uploaded notification to brand or creator.
     */
    public function notifyDeliverableUploaded(User $user, array $collaborationData): Notification
    {
        // Determine if this is a confirmation notification for creator or notification for brand
        $isConfirmation = $collaborationData['is_confirmation'] ?? false;

        if ($isConfirmation) {
            // Notification for creator (confirmation)
            $title = 'Deliverable Uploaded';
            $message = "You uploaded deliverables to {$collaborationData['brand_name']}";
        } else {
            // Notification for brand (new upload)
            $title = 'Deliverable Uploaded';
            $message = "{$collaborationData['creator_name']} has uploaded deliverables for review";
        }

        return $this->create(
            user: $user,
            type: 'deliverable_uploaded',
            title: $title,
            message: $message,
            data: $collaborationData,
            actionUrl: "/collaborations/{$collaborationData['uuid']}"
        );
    }

    /**
     * Send deliverable approved notification to creator.
     */
    public function notifyDeliverableApproved(User $creator, array $collaborationData): Notification
    {
        return $this->create(
            user: $creator,
            type: 'deliverable_approved',
            title: 'Deliverable Approved',
            message: 'Your deliverable has been approved and payment is being processed',
            data: $collaborationData,
            actionUrl: "/collaborations/{$collaborationData['uuid']}"
        );
    }

    /**
     * Send revision requested notification to creator or brand.
     */
    public function notifyRevisionRequested(User $user, array $revisionData): Notification
    {
        // Determine if this is a confirmation notification for brand or notification for creator
        $isConfirmation = $revisionData['is_confirmation'] ?? false;

        if ($isConfirmation) {
            // Notification for brand (confirmation)
            $title = 'Revision Requested';
            $message = "You requested revisions: {$revisionData['notes']}";
        } else {
            // Notification for creator (revision request)
            $title = 'Revision Requested';
            $message = "The brand has requested revisions: {$revisionData['notes']}";
        }

        return $this->create(
            user: $user,
            type: 'revision_requested',
            title: $title,
            message: $message,
            data: $revisionData,
            actionUrl: "/collaborations/{$revisionData['collaboration_uuid']}"
        );
    }

    /**
     * Send payment escrowed notification.
     */
    public function notifyPaymentEscrowed(User $user, array $paymentData, bool $isBrand): Notification
    {
        $message = $isBrand
            ? "Your payment of NPR {$paymentData['amount']} is secured in escrow for this collaboration"
            : "Brand has paid! NPR {$paymentData['amount']} is secured in escrow. You can start working on the deliverables.";

        return $this->create(
            user: $user,
            type: 'payment_escrowed',
            title: 'Payment Secured in Escrow',
            message: $message,
            data: $paymentData,
            actionUrl: "/collaborations/{$paymentData['uuid']}"
        );
    }

    /**
     * Send payment released notification to creator.
     */
    public function sendPaymentReleasedNotification(User $creator, $collaboration, float $netAmount): Notification
    {
        return $this->create(
            user: $creator,
            type: 'payment_released',
            title: 'Payment Released',
            message: "NPR {$netAmount} has been released to your wallet from collaboration #{$collaboration->id}",
            data: [
                'collaboration_uuid' => $collaboration->uuid,
                'net_amount'         => $netAmount,
                'total_amount'       => $collaboration->agreed_price,
            ],
            actionUrl: '/wallet'
        );
    }

    /**
     * Send payout approved notification to creator.
     */
    public function notifyPayoutApproved(User $creator, array $payoutData): Notification
    {
        return $this->create(
            user: $creator,
            type: 'payout_approved',
            title: 'Payout Approved',
            message: "Your payout request of NPR {$payoutData['amount']} has been approved and is being processed",
            data: $payoutData,
            actionUrl: '/payouts'
        );
    }

    /**
     * Send payout rejected notification to creator.
     */
    public function notifyPayoutRejected(User $creator, array $payoutData): Notification
    {
        return $this->create(
            user: $creator,
            type: 'payout_rejected',
            title: 'Payout Rejected',
            message: "Your payout request has been rejected. Reason: {$payoutData['reason']}",
            data: $payoutData,
            actionUrl: '/payouts'
        );
    }

    /**
     * Send new message notification.
     */
    public function notifyNewMessage(User $recipient, array $messageData): Notification
    {
        return $this->create(
            user: $recipient,
            type: 'new_message',
            title: 'New Message',
            message: "{$messageData['sender_name']}: {$messageData['preview']}",
            data: $messageData,
            actionUrl: "/collaborations/{$messageData['collaboration_uuid']}/messages"
        );
    }

    /**
     * Send collaboration declined notification to brand or creator.
     */
    public function notifyCollaborationDeclined(User $user, array $collaborationData): Notification
    {
        // Determine if this is a confirmation notification for creator or notification for brand
        $isConfirmation = $collaborationData['is_confirmation'] ?? false;

        if ($isConfirmation) {
            // Notification for creator (confirmation)
            $title = 'Collaboration Declined';
            $message = "You declined the collaboration request from {$collaborationData['brand_name']}";
        } else {
            // Notification for brand (decline notification)
            $title = 'Collaboration Declined';
            $message = "{$collaborationData['creator_name']} has declined your collaboration request";
        }

        return $this->create(
            user: $user,
            type: 'collaboration_declined',
            title: $title,
            message: $message,
            data: $collaborationData,
            actionUrl: "/collaborations/{$collaborationData['uuid']}"
        );
    }

    /**
     * Send collaboration cancelled notification.
     */
    public function notifyCollaborationCancelled(User $user, array $collaborationData): Notification
    {
        return $this->create(
            user: $user,
            type: 'collaboration_cancelled',
            title: 'Collaboration Cancelled',
            message: "The collaboration has been cancelled. {$collaborationData['reason']}",
            data: $collaborationData,
            actionUrl: "/collaborations/{$collaborationData['uuid']}"
        );
    }

    /**
     * Send counter offer notification to brand or creator.
     */
    public function notifyCounterOffer(User $user, array $collaborationData): Notification
    {
        // Determine if this is a confirmation notification for creator or notification for brand
        $isConfirmation = $collaborationData['is_confirmation'] ?? false;

        if ($isConfirmation) {
            // Notification for creator (confirmation)
            $title = 'Counter Offer Sent';
            $message = "You sent a counter offer to {$collaborationData['brand_name']}: {$collaborationData['message']}";
        } else {
            // Notification for brand (new counter offer)
            $title = 'Counter Offer Received';
            $message = "{$collaborationData['creator_name']} has sent a counter offer: {$collaborationData['message']}";
        }

        return $this->create(
            user: $user,
            type: 'counter_offer',
            title: $title,
            message: $message,
            data: $collaborationData,
            actionUrl: "/collaborations/{$collaborationData['uuid']}"
        );
    }

    /**
     * Send rating received notification.
     */
    public function notifyRatingReceived(User $user, array $ratingData): Notification
    {
        return $this->create(
            user: $user,
            type: 'rating_received',
            title: 'New Rating Received',
            message: "You received a {$ratingData['rating']}-star rating: {$ratingData['comment']}",
            data: $ratingData,
            actionUrl: "/collaborations/{$ratingData['collaboration_uuid']}"
        );
    }

    /**
     * Get user's notifications with pagination.
     */
    public function getUserNotifications(User $user, int $perPage = 20, ?bool $unreadOnly = null)
    {
        $query = Notification::where('user_id', $user->id);

        if ($unreadOnly === true) {
            $query->unread();
        } elseif ($unreadOnly === false) {
            $query->read();
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    /**
     * Get unread notification count for user.
     */
    public function getUnreadCount(User $user): int
    {
        return Notification::where('user_id', $user->id)->unread()->count();
    }

    /**
     * Mark notification as read.
     */
    public function markAsRead(string $uuid, User $user): bool
    {
        $notification = Notification::where('uuid', $uuid)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $notification->markAsRead();

        return true;
    }

    /**
     * Mark all notifications as read for user.
     */
    public function markAllAsRead(User $user): int
    {
        return Notification::where('user_id', $user->id)
            ->unread()
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
    }

    /**
     * Delete notification.
     */
    public function delete(string $uuid, User $user): bool
    {
        $notification = Notification::where('uuid', $uuid)
            ->where('user_id', $user->id)
            ->firstOrFail();

        return $notification->delete();
    }
}
