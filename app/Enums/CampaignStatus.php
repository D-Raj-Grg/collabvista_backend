<?php

namespace App\Enums;

enum CampaignStatus: string
{
    case DRAFT = 'DRAFT';
    case OPEN = 'OPEN';
    case IN_PROGRESS = 'IN_PROGRESS';
    case COMPLETED = 'COMPLETED';
    case CANCELLED = 'CANCELLED';

    /**
     * Get the display name for the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::DRAFT       => 'Draft',
            self::OPEN        => 'Open',
            self::IN_PROGRESS => 'In Progress',
            self::COMPLETED   => 'Completed',
            self::CANCELLED   => 'Cancelled',
        };
    }

    /**
     * Get the badge color for the status.
     */
    public function badgeColor(): string
    {
        return match ($this) {
            self::DRAFT       => 'gray',
            self::OPEN        => 'blue',
            self::IN_PROGRESS => 'yellow',
            self::COMPLETED   => 'green',
            self::CANCELLED   => 'red',
        };
    }

    /**
     * Check if campaign can accept applications.
     */
    public function canAcceptApplications(): bool
    {
        return in_array($this, [self::OPEN]);
    }

    /**
     * Check if campaign is active.
     */
    public function isActive(): bool
    {
        return in_array($this, [self::OPEN, self::IN_PROGRESS]);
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
