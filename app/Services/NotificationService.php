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
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => $data,
            'action_url' => $actionUrl,
        ]);

        // Broadcast real-time notification event via Reverb
        broadcast(new NotificationSent($notification));

        return $notification;
    }

    /**
     * Send collaboration request notification to creator.
     */
    public function notifyCollaborationRequest(User $creator, array $collaborationData): Notification
    {
        return $this->create(
            user: $creator,
            type: 'collaboration_request',
            title: 'New Collaboration Request',
            message: "You have received a new collaboration request from {$collaborationData['brand_name']}",
            data: $collaborationData,
            actionUrl: "/collaborations/{$collaborationData['uuid']}"
        );
    }

    /**
     * Send collaboration accepted notification to brand.
     */
    public function notifyCollaborationAccepted(User $brandUser, array $collaborationData): Notification
    {
        return $this->create(
            user: $brandUser,
            type: 'collaboration_accepted',
            title: 'Collaboration Accepted',
            message: "Your collaboration request has been accepted by {$collaborationData['creator_name']}",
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
     * Send deliverable uploaded notification to brand.
     */
    public function notifyDeliverableUploaded(User $brandUser, array $collaborationData): Notification
    {
        return $this->create(
            user: $brandUser,
            type: 'deliverable_uploaded',
            title: 'Deliverable Uploaded',
            message: "{$collaborationData['creator_name']} has uploaded deliverables for review",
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
     * Send revision requested notification to creator.
     */
    public function notifyRevisionRequested(User $creator, array $revisionData): Notification
    {
        return $this->create(
            user: $creator,
            type: 'revision_requested',
            title: 'Revision Requested',
            message: "The brand has requested revisions: {$revisionData['notes']}",
            data: $revisionData,
            actionUrl: "/collaborations/{$revisionData['collaboration_uuid']}"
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
                'net_amount' => $netAmount,
                'total_amount' => $collaboration->agreed_price,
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
