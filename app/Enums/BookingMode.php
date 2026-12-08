<?php

namespace App\Enums;

enum BookingMode: string
{
    case Studio = 'studio';
    case HouseCall = 'house_call';

    public function label(): string
    {
        return $this === self::Studio ? 'At the studio' : 'House call';
    }
}
