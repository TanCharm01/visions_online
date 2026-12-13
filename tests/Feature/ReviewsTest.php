<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: tests/Feature/ReviewsTest.php
 * AI Contribution: 70% AI-Assisted | 30% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the Pest test code: set-up with factories, HTTP calls and assertions.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove the scenarios this file must prove (what each page and rule
 *     has to do for the client). I also reviewed, tested and debugged this file by hand before
 *     each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

use App\Booking\BookingService;
use App\Booking\Quote;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Review;
use App\Models\Service;
use App\Models\Stylist;
use App\Models\User;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow('2026-12-02 10:00');
    $this->stylist = Stylist::factory()->withHours([4], '09:00', '18:00')->create(['area' => 'Oxon Hill']);
    $this->service = Service::factory()->for($this->stylist)->create(['name' => 'Knotless Braids', 'price' => 25000, 'duration_min' => 180]);
    $this->customer = User::factory()->customer()->create(['name' => 'Ama Mensah']);
});

afterEach(fn () => Carbon::setTestNow());

function reviewableBooking(BookingStatus $status = BookingStatus::Completed): Booking
{
    $quote = Quote::fromInput(test()->stylist, ['service' => test()->service->id, 'length' => 'shoulder', 'mode' => 'studio', 'date' => '2026-12-03', 'time' => '09:00']);
    $booking = app(BookingService::class)->create(test()->customer, $quote, [
        'contact_name' => 'Ama Mensah', 'contact_email' => 'ama@example.com', 'contact_phone' => '(301) 555-0102',
    ]);
    $booking->forceFill(['status' => $status, 'payment_status' => PaymentStatus::PaidInFull, 'amount_paid' => $booking->total, 'expires_at' => null])->save();

    return $booking->fresh();
}

test('a client reviews a completed booking and the stylist rating updates', function () {
    $booking = reviewableBooking();

    $this->actingAs($this->customer)->get(route('bookings.show', $booking))->assertSee('How was your visit?');

    $this->post(route('bookings.review', $booking), ['rating' => 4, 'body' => 'Neat braids, lasted six weeks.'])
        ->assertRedirect(route('bookings.show', $booking))->assertSessionHas('status');

    $review = Review::sole();
    expect($review->booking_id)->toBe($booking->id)
        ->and($review->customer_id)->toBe($this->customer->id)
        ->and($review->stylist_id)->toBe($this->stylist->id)
        ->and($review->service_name)->toBe('Knotless Braids');

    $stylist = $this->stylist->fresh();
    expect($stylist->review_count)->toBe(1)->and((string) $stylist->rating_avg)->toBe('4.0');

    $this->get(route('stylists.show', ['stylist' => $this->stylist, 'tab' => 'reviews']))->assertSee('Neat braids, lasted six weeks.');
    $this->get(route('bookings.show', $booking))->assertSee('Your review')->assertDontSee('How was your visit?');
});

test('only once per booking', function () {
    $booking = reviewableBooking();

    $this->actingAs($this->customer)->post(route('bookings.review', $booking), ['rating' => 5, 'body' => 'Wonderful service.']);
    $this->post(route('bookings.review', $booking), ['rating' => 1, 'body' => 'Changed my mind.'])->assertForbidden();

    expect(Review::count())->toBe(1)->and(Review::sole()->rating)->toBe(5);
});

test('not before the appointment is completed', function (BookingStatus $status) {
    $booking = reviewableBooking($status);

    $this->actingAs($this->customer)->post(route('bookings.review', $booking), ['rating' => 5, 'body' => 'Wonderful service.'])
        ->assertForbidden();
    expect(Review::count())->toBe(0);
})->with([BookingStatus::Pending, BookingStatus::Confirmed, BookingStatus::Cancelled, BookingStatus::Declined]);

test('only the client who booked can review', function () {
    $booking = reviewableBooking();

    $this->actingAs(User::factory()->customer()->create())
        ->post(route('bookings.review', $booking), ['rating' => 5, 'body' => 'Wonderful service.'])
        ->assertForbidden();
    expect(Review::count())->toBe(0);
});

test('a review needs a rating from 1 to 5 and a few words', function () {
    $booking = reviewableBooking();

    $this->actingAs($this->customer)->post(route('bookings.review', $booking), ['rating' => 7, 'body' => 'ok'])
        ->assertSessionHasErrors(['rating', 'body']);
    expect(Review::count())->toBe(0);
});
