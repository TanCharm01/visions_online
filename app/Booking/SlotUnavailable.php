<?php

namespace App\Booking;

use RuntimeException;

/** The chosen start time cannot be booked: taken meanwhile, blocked, or outside working hours. */
class SlotUnavailable extends RuntimeException
{
    public function __construct(string $message = 'That time was just taken. Please pick another.')
    {
        parent::__construct($message);
    }
}
