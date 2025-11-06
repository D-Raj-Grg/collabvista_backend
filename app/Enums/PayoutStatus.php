<?php

namespace App\Enums;

enum PayoutStatus: string
{
    case PENDING = 'PENDING';
    case APPROVED = 'APPROVED';
    case PROCESSING = 'PROCESSING';
    case COMPLETED = 'COMPLETED';
    case REJECTED = 'REJECTED';

    /**
     * Get the display name for the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::PENDING    => 'Pending Approval',
            self::APPROVED   => 'Approved',
            self::PROCESSING => 'Processing',
            self::COMPLETED  => 'Completed',
            self::REJECTED   => 'Rejected',
        };
    }

    /**
     * Get the badge color for the status.
     */
    public function badgeColor(): string
    {
        return match ($this) {
            self::PENDING    => 'yellow',
            self::APPROVED   => 'blue',
            self::PROCESSING => 'indigo',
            self::COMPLETED  => 'green',
            self::REJECTED   => 'red',
        };
    }

    /**
     * Check if payout is currently being processed.
     */
    public function isProcessing(): bool
    {
        return in_array($this, [self::APPROVED, self::PROCESSING]);
    }

    /**
     * Check if payout is finalized (completed or rejected).
     */
    public function isFinalized(): bool
    {
        return in_array($this, [self::COMPLETED, self::REJECTED]);
    }

    /**
     * Check if payout can be cancelled.
     */
    public function canBeCancelled(): bool
    {
        return $this === self::PENDING;
    }

    /**
     * Check if payout requires admin action.
     */
    public function requiresAdminAction(): bool
    {
        return $this === self::PENDING;
    }

    /**
     * Get all available statuses.
     *
     * @return array<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
