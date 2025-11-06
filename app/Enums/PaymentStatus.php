<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case PENDING = 'PENDING';
    case ESCROWED = 'ESCROWED';
    case RELEASED = 'RELEASED';
    case REFUNDED = 'REFUNDED';

    /**
     * Get the display name for the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::PENDING  => 'Pending',
            self::ESCROWED => 'Escrowed',
            self::RELEASED => 'Released',
            self::REFUNDED => 'Refunded',
        };
    }

    /**
     * Get the badge color for the status.
     */
    public function badgeColor(): string
    {
        return match ($this) {
            self::PENDING  => 'yellow',
            self::ESCROWED => 'blue',
            self::RELEASED => 'green',
            self::REFUNDED => 'gray',
        };
    }

    /**
     * Check if payment is completed (finalized).
     */
    public function isCompleted(): bool
    {
        return in_array($this, [self::RELEASED, self::REFUNDED]);
    }

    /**
     * Check if payment is in escrow (funds held).
     */
    public function isEscrowed(): bool
    {
        return $this === self::ESCROWED;
    }

    /**
     * Check if payment can be refunded.
     */
    public function canBeRefunded(): bool
    {
        return in_array($this, [self::ESCROWED, self::RELEASED]);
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
