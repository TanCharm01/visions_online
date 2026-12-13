<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: tests/Feature/PrivacyTest.php
 * AI Contribution: 60% AI-Assisted | 40% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the Pest test code that turns each case into an automated check.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the attack and failure cases themselves (tampered input,
 *     double clicks, repeat payments, weak passwords, bad uploads), which came from my manual
 *     stress-testing and security review. I also reviewed, tested and debugged this file by
 *     hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

use App\Auth\AccountDeletion;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Review;
use App\Models\Stylist;
use App\Models\StylistApplication;
use App\Booking\BookingService;
use App\Booking\Quote;
use App\Enums\PaymentStatus;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;

/*
| Privacy notice, terms, account deletion and the branded error pages.
*/

afterEach(fn () => Carbon::setTestNow());

/** A paid booking for this customer, moved to the given status and start time. */
function privacyBooking(User $customer, BookingStatus $status, Carbon $startsAt): Booking
{
    Carbon::setTestNow('2026-12-02 10:00');
    $stylist = Stylist::factory()->withHours([4], '09:00', '18:00')->create();
    $service = Service::factory()->for($stylist)->create(['price' => 20000, 'duration_min' => 120]);
    $quote = Quote::fromInput($stylist, ['service' => $service->id, 'length' => 'shoulder', 'mode' => 'studio', 'date' => '2026-12-03', 'time' => '09:00']);
    $booking = app(BookingService::class)->create($customer, $quote, [
        'contact_name' => 'Ama Mensah', 'contact_email' => 'ama@example.com', 'contact_phone' => '(301) 555-0102',
    ]);
    Carbon::setTestNow();
    $booking->forceFill(['status' => $status, 'payment_status' => PaymentStatus::PaidInFull, 'amount_paid' => $booking->total, 'expires_at' => null,
        'starts_at' => $startsAt, 'ends_at' => $startsAt->copy()->addHours(2), 'address_line' => '1 Palmer Road'])->save();

    return $booking->fresh();
}

test('the privacy and terms pages are public and linked from every page', function () {
    $this->get('/privacy')->assertOk()->assertSee('Privacy notice')->assertSee('There are no analytics');
    $this->get('/terms')->assertOk()->assertSee('Cancellation policy and refunds')->assertSee(config('visions.pricing.deposit_percent').'% deposit');
    $this->get('/')->assertSee(route('privacy'), false)->assertSee(route('terms'), false);
});

test('a customer can delete their account with their password', function () {
    $user = User::factory()->customer()->create(['name' => 'Ama Mensah', 'phone' => '(301) 555-0102', 'saved_address' => '1 Palmer Road']);
    $past = privacyBooking($user, BookingStatus::Completed, now()->subWeek());
    (new Review(['rating' => 5, 'body' => 'Lovely neat braids, thank you!']))
        ->forceFill(['booking_id' => $past->id, 'customer_id' => $user->id, 'stylist_id' => $past->stylist_id])->save();

    $this->actingAs($user)->delete('/account', ['password' => 'password'])->assertRedirect(route('home'));

    $this->assertGuest();
    $user->refresh();
    $past->refresh();
    expect($user->name)->toBe(AccountDeletion::NAME)
        ->and($user->email)->toEndWith('@deleted.invalid')
        ->and($user->phone)->toBeNull()->and($user->saved_address)->toBeNull()
        ->and($past->contact_name)->toBe(AccountDeletion::NAME)
        ->and($past->address_line)->toBeNull()
        ->and($past->total)->toBeGreaterThan(0) // accounting record kept
        ->and($past->review->reviewerName())->toBe('Former client');

    // Nobody can sign in to it again.
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->assertGuest();
});

test('deleting needs the right password', function () {
    $user = User::factory()->customer()->create();

    $this->actingAs($user)->delete('/account', ['password' => 'wrong'])->assertSessionHasErrors('password', null, 'deleteAccount');
    expect($user->refresh()->name)->not->toBe(AccountDeletion::NAME);
});

test('an account with upcoming appointments cannot be deleted yet', function () {
    $user = User::factory()->customer()->create();
    privacyBooking($user, BookingStatus::Confirmed, now()->addWeek());

    $this->actingAs($user)->get('/account?tab=profile')->assertSee('Cancel them first');
    $this->actingAs($user)->delete('/account', ['password' => 'password'])->assertSessionHasErrors('password', null, 'deleteAccount');
    expect($user->refresh()->name)->not->toBe(AccountDeletion::NAME);
});

test('stylist applications and their photos are removed with the account', function () {
    \Illuminate\Support\Facades\Storage::fake('uploads');
    $user = User::factory()->customer()->create();
    $app = $user->stylistApplications()->create(['business_name' => 'Glow', 'owner_name' => 'Ama Mensah', 'email' => 'ama@example.com', 'phone' => '(301) 555-0102',
        'categories' => ['Braids'], 'offers_studio' => true, 'offers_house_call' => false, 'area' => config('visions.catalogue.areas')[0], 'bio' => 'Ten years of braiding.']);
    \Illuminate\Support\Facades\Storage::disk('uploads')->put('applications/'.$app->id.'/a.jpg', 'x');
    $app->photos()->create(['path' => 'applications/'.$app->id.'/a.jpg']);

    app(AccountDeletion::class)->delete($user);

    expect(StylistApplication::count())->toBe(0);
    \Illuminate\Support\Facades\Storage::disk('uploads')->assertMissing('applications/'.$app->id.'/a.jpg');
});

test('stylists and admins cannot delete their own accounts here', function () {
    expect(app(AccountDeletion::class)->blocker(Stylist::factory()->create()->user))->toContain('Visions team')
        ->and(app(AccountDeletion::class)->blocker(User::factory()->admin()->create()))->toContain('Visions team');
});

test('error pages are branded and never show details', function (int $code, string $text) {
    Route::get('/_test_error', fn () => abort($code, 'secret internal detail'));

    $this->get('/_test_error')->assertStatus($code)->assertSee($text, false)->assertSee('Back to home')
        ->assertDontSee('secret internal detail')->assertHeader('X-Frame-Options', 'DENY');
})->with([
    [403, 'This page isn&#039;t yours to open'],
    [404, 'We couldn&#039;t find that page'],
    [419, 'This page timed out'],
    [429, 'Too many tries'],
    [500, 'Something went wrong on our side'],
    [503, 'Back soon'],
]);

test('a crash shows the branded page, not the error', function () {
    config(['app.debug' => false]);
    Route::get('/_test_crash', fn () => throw new RuntimeException('database password is hunter2'));

    $this->get('/_test_crash')->assertStatus(500)->assertSee('Something went wrong on our side')->assertDontSee('hunter2');
});
