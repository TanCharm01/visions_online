<?php

namespace App\Booking;

use RuntimeException;

/** A status change that is not allowed in the booking's current state. The message is shown to the user. */
class InvalidBookingAction extends RuntimeException {}
