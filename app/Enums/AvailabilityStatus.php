<?php

namespace App\Enums;

enum AvailabilityStatus: string
{
    case AVAILABLE = 'AVAILABLE';
    case BUSY = 'BUSY';
    case NOT_AVAILABLE = 'NOT_AVAILABLE';

    /**
     * Get the display name for the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::AVAILABLE     => 'Available',
            self::BUSY          => 'Busy',
            self::NOT_AVAILABLE => 'Not Available',
        };
    }

    /**
     * Get the badge color for the status.
     */
    public function badgeColor(): string
    {
        return match ($this) {
            self::AVAILABLE     => 'green',
            self::BUSY          => 'yellow',
            self::NOT_AVAILABLE => 'red',
        };
    }

    /**
     * Check if creator can accept new work.
     */
    public function canAcceptWork(): bool
    {
        return $this === self::AVAILABLE;
    }

    /**
     * Get description for the status.
     */
    public function description(): string
    {
        return match ($this) {
            self::AVAILABLE     => 'Open to new collaborations',
            self::BUSY          => 'Limited availability',
            self::NOT_AVAILABLE => 'Not accepting new work',
        };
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
