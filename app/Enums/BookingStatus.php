<?php

namespace App\Enums;

/** Decision D1: Declined is kept apart from Cancelled. */
enum BookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Declined = 'declined';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Tag colour class from the prototype: g green, b blue, o orange, r red. */
    public function tagClass(): string
    {
        return match ($this) {
            self::Confirmed => 'g',
            self::Completed => 'b',
            self::Pending => 'o',
            self::Cancelled, self::Declined => 'r',
        };
    }

    /** Statuses that still hold the stylist's time. */
    public static function holding(): array
    {
        return [self::Pending, self::Confirmed];
    }
}
