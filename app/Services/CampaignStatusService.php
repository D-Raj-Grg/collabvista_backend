<?php

namespace App\Services;

use App\Models\Campaign;

class CampaignStatusService
{
    /**
     * Define valid status transitions.
     * Key = current status, Value = array of allowed next statuses.
     */
    private const VALID_TRANSITIONS = [
        'DRAFT'     => ['RUNNING', 'CANCELLED'],
        'RUNNING'   => ['PAUSED', 'COMPLETED', 'CANCELLED'],
        'PAUSED'    => ['RUNNING', 'CANCELLED'],
        'COMPLETED' => [], // Terminal state
        'CANCELLED' => [], // Terminal state
    ];

    /**
     * Check if a status transition is valid.
     */
    public static function canTransition(string $currentStatus, string $newStatus): bool
    {
        if ($currentStatus === $newStatus) {
            return false; // No self-transition
        }

        $allowedTransitions = self::VALID_TRANSITIONS[$currentStatus] ?? [];

        return in_array($newStatus, $allowedTransitions, true);
    }

    /**
     * Validate status transition and return detailed error if invalid.
     *
     * @return array{success: bool, error?: string, code?: string}
     */
    public static function validateTransition(Campaign $campaign, string $newStatus): array
    {
        $currentStatus = $campaign->status;

        // Check if transition is allowed by state machine
        if (!self::canTransition($currentStatus, $newStatus)) {
            return [
                'success' => false,
                'error'   => "Cannot transition from {$currentStatus} to {$newStatus}",
                'code'    => 'INVALID_TRANSITION',
            ];
        }

        // Additional validation for specific transitions
        if ($newStatus === 'COMPLETED') {
            return self::validateCompletion($campaign);
        }

        if ($newStatus === 'CANCELLED') {
            return self::validateCancellation($campaign);
        }

        return ['success' => true];
    }

    /**
     * Validate if campaign can be completed.
     * Requirements:
     * 1. All collaborations must be in terminal states
     * 2. All payments must be settled.
     */
    private static function validateCompletion(Campaign $campaign): array
    {
        // Check for active collaborations
        $activeCollaborations = $campaign->collaborations()
            ->whereIn('status', ['PENDING', 'ACCEPTED', 'IN_PROGRESS', 'DELIVERED'])
            ->count();

        if ($activeCollaborations > 0) {
            return [
                'success' => false,
                'error'   => "Cannot complete campaign with {$activeCollaborations} active collaboration(s). All collaborations must be completed, cancelled, or disputed.",
                'code'    => 'ACTIVE_COLLABORATIONS_EXIST',
            ];
        }

        // Check for unsettled payments
        $unsettledPayments = $campaign->collaborations()
            ->whereHas('payment', function ($query): void {
                $query->whereNotIn('status', ['RELEASED', 'REFUNDED']);
            })
            ->count();

        if ($unsettledPayments > 0) {
            return [
                'success' => false,
                'error'   => "Cannot complete campaign with {$unsettledPayments} unsettled payment(s). All payments must be released or refunded.",
                'code'    => 'PAYMENTS_NOT_SETTLED',
            ];
        }

        return ['success' => true];
    }

    /**
     * Validate if campaign can be cancelled.
     * Requirement: No active collaborations.
     */
    private static function validateCancellation(Campaign $campaign): array
    {
        $activeCollaborations = $campaign->collaborations()
            ->whereIn('status', ['PENDING', 'ACCEPTED', 'IN_PROGRESS', 'DELIVERED'])
            ->count();

        if ($activeCollaborations > 0) {
            return [
                'success' => false,
                'error'   => "Cannot cancel campaign with {$activeCollaborations} active collaboration(s). Please resolve all collaborations first.",
                'code'    => 'ACTIVE_COLLABORATIONS_EXIST',
            ];
        }

        return ['success' => true];
    }

    /**
     * Get available status transitions for a campaign.
     *
     * @return array<string>
     */
    public static function getAvailableTransitions(Campaign $campaign): array
    {
        $currentStatus = $campaign->status;
        $allowedTransitions = self::VALID_TRANSITIONS[$currentStatus] ?? [];
        $availableTransitions = [];

        foreach ($allowedTransitions as $status) {
            $validation = self::validateTransition($campaign, $status);
            if ($validation['success']) {
                $availableTransitions[] = $status;
            }
        }

        return $availableTransitions;
    }

    /**
     * Get reason why a transition is blocked.
     */
    public static function getBlockedReason(Campaign $campaign, string $newStatus): ?string
    {
        if (!self::canTransition($campaign->status, $newStatus)) {
            return "Status transition from {$campaign->status} to {$newStatus} is not allowed";
        }

        $validation = self::validateTransition($campaign, $newStatus);

        return $validation['success'] ? null : $validation['error'];
    }
}
