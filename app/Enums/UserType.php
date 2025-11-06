<?php

namespace App\Enums;

enum UserType: string
{
    case CREATOR = 'CREATOR';
    case BRAND = 'BRAND';
    case ADMIN = 'ADMIN';

    /**
     * Get the display name for the user type.
     */
    public function label(): string
    {
        return match ($this) {
            self::CREATOR => 'Creator',
            self::BRAND   => 'Brand',
            self::ADMIN   => 'Administrator',
        };
    }

    /**
     * Get the description for the user type.
     */
    public function description(): string
    {
        return match ($this) {
            self::CREATOR => 'Content creator offering services',
            self::BRAND   => 'Brand or company seeking creators',
            self::ADMIN   => 'Platform administrator',
        };
    }

    /**
     * Check if user type can create services.
     */
    public function canCreateServices(): bool
    {
        return $this === self::CREATOR;
    }

    /**
     * Check if user type can create campaigns.
     */
    public function canCreateCampaigns(): bool
    {
        return $this === self::BRAND;
    }

    /**
     * Check if user type has admin privileges.
     */
    public function isAdmin(): bool
    {
        return $this === self::ADMIN;
    }

    /**
     * Get organization limit for this user type.
     */
    public function organizationLimit(): int
    {
        return match ($this) {
            self::CREATOR => 1, // Creators limited to 1 organization
            self::BRAND   => 999, // Brands can have multiple
            self::ADMIN   => 999, // Admins unlimited
        };
    }

    /**
     * Get all available user types.
     *
     * @return array<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
