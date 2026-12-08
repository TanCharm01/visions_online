<?php

use App\Booking\BookingService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
| Unpaid bookings hold their time for config('visions.booking.payment_hold_minutes').
| Holds are also released whenever someone books, so this only keeps the calendars
| tidy. On the server, cron runs `php artisan schedule:run` every minute.
*/
Artisan::command('bookings:release-holds', function (BookingService $bookings) {
    $released = $bookings->releaseExpiredHolds();
    $this->info("Released {$released} expired unpaid ".str('hold')->plural($released).'.');
})->purpose('Cancel unpaid bookings whose payment window has ended and free their time');

Schedule::command('bookings:release-holds')->everyMinute()->withoutOverlapping();
