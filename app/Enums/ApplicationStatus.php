<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting review',
            self::Approved => 'Approved',
            self::Rejected => 'Not approved',
        };
    }

    public function tagClass(): string
    {
        return match ($this) {
            self::Pending => 'o',
            self::Approved => 'g',
            self::Rejected => 'r',
        };
    }
}
