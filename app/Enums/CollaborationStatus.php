<?php

namespace App\Enums;

enum CollaborationStatus: string
{
    case PENDING = 'PENDING';
    case ACCEPTED = 'ACCEPTED';
    case IN_PROGRESS = 'IN_PROGRESS';
    case DELIVERED = 'DELIVERED';
    case COMPLETED = 'COMPLETED';
    case CANCELLED = 'CANCELLED';
    case DISPUTED = 'DISPUTED';

    /**
     * Get the display name for the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::PENDING     => 'Pending',
            self::ACCEPTED    => 'Accepted',
            self::IN_PROGRESS => 'In Progress',
            self::DELIVERED   => 'Delivered',
            self::COMPLETED   => 'Completed',
            self::CANCELLED   => 'Cancelled',
            self::DISPUTED    => 'Disputed',
        };
    }

    /**
     * Get the badge color for the status.
     */
    public function badgeColor(): string
    {
        return match ($this) {
            self::PENDING     => 'yellow',
            self::ACCEPTED    => 'blue',
            self::IN_PROGRESS => 'indigo',
            self::DELIVERED   => 'purple',
            self::COMPLETED   => 'green',
            self::CANCELLED   => 'gray',
            self::DISPUTED    => 'red',
        };
    }

    /**
     * Check if collaboration can be modified.
     */
    public function canBeModified(): bool
    {
        return in_array($this, [self::PENDING, self::ACCEPTED, self::IN_PROGRESS]);
    }

    /**
     * Check if collaboration is completed.
     */
    public function isCompleted(): bool
    {
        return in_array($this, [self::COMPLETED, self::CANCELLED]);
    }

    /**
     * Check if collaboration is in active state.
     */
    public function isActive(): bool
    {
        return in_array($this, [self::ACCEPTED, self::IN_PROGRESS, self::DELIVERED]);
    }

    /**
     * Check if collaboration requires action.
     */
    public function requiresAction(): bool
    {
        return in_array($this, [self::PENDING, self::DELIVERED, self::DISPUTED]);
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
