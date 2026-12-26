<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: routes/console.php
 * AI Contribution: 70% AI-Assisted | 30% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the bookings:release-holds command and its schedule.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove the payment-hold rule this command enforces and the server
 *     cron set-up. I also reviewed, tested and debugged this file by hand before each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

use App\Booking\BookingService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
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

// Only needed where the security log is a database table; log files are pruned by themselves.
Artisan::command('security-log:prune', function () {
    $deleted = DB::table('security_events')->where('created_at', '<', now()->subDays((int) config('logging.channels.security.days')))->delete();
    $this->info("Deleted {$deleted} old security log ".str('entry')->plural($deleted).'.');
})->purpose('Delete security events older than SECURITY_LOG_DAYS');

Schedule::command('bookings:release-holds')->everyMinute()->withoutOverlapping();
