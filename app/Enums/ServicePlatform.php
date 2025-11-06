<?php

namespace App\Enums;

enum ServicePlatform: string
{
    case TIKTOK = 'TIKTOK';
    case INSTAGRAM = 'INSTAGRAM';
    case YOUTUBE = 'YOUTUBE';
    case FACEBOOK = 'FACEBOOK';
    case TWITTER = 'TWITTER';
    case OTHER = 'OTHER';

    /**
     * Get the display name for the platform.
     */
    public function label(): string
    {
        return match ($this) {
            self::TIKTOK    => 'TikTok',
            self::INSTAGRAM => 'Instagram',
            self::YOUTUBE   => 'YouTube',
            self::FACEBOOK  => 'Facebook',
            self::TWITTER   => 'Twitter (X)',
            self::OTHER     => 'Other Platform',
        };
    }

    /**
     * Get the icon or color for the platform.
     */
    public function color(): string
    {
        return match ($this) {
            self::TIKTOK    => '#000000',
            self::INSTAGRAM => '#E4405F',
            self::YOUTUBE   => '#FF0000',
            self::FACEBOOK  => '#1877F2',
            self::TWITTER   => '#1DA1F2',
            self::OTHER     => '#6B7280',
        };
    }

    /**
     * Get all available platforms.
     *
     * @return array<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
