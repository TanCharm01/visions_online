<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: tests/Feature/StudioBookingsTest.php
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
use App\Models\Service;
use App\Models\Stylist;
use App\Models\User;
use App\Notifications\BookingStatusChanged;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Carbon::setTestNow('2026-12-02 10:00'); // a Wednesday
    Notification::fake();

    // Works Thursdays and Fridays, 9:00 to 18:00.
    $this->stylist = Stylist::factory()->withHours([4, 5], '09:00', '18:00')->create(['area' => 'Oxon Hill']);
    $this->service = Service::factory()->for($this->stylist)->create(['name' => 'Knotless Braids', 'price' => 25000, 'duration_min' => 180]);
    $this->customer = User::factory()->customer()->create(['name' => 'Ama Mensah']);
    $this->other = Stylist::factory()->withHours([4], '09:00', '18:00')->create();
});

afterEach(fn () => Carbon::setTestNow());

/** A booking for $this->stylist, paid (deposit) unless told otherwise. */
function studioBooking(string $date = '2026-12-03', string $time = '09:00', bool $paid = true): Booking
{
    $quote = Quote::fromInput(test()->stylist, ['service' => test()->service->id, 'length' => 'shoulder', 'mode' => 'studio', 'date' => $date, 'time' => $time]);
    $booking = app(BookingService::class)->create(test()->customer, $quote, [
        'contact_name' => 'Ama Mensah', 'contact_email' => 'ama@example.com', 'contact_phone' => '(301) 555-0102',
    ]);

    if ($paid) {
        $booking->forceFill(['payment_status' => PaymentStatus::DepositPaid, 'amount_paid' => $booking->amount_due_now, 'expires_at' => null])->save();
    }

    return $booking->fresh();
}

function asStylist(): User
{
    return test()->stylist->user;
}

test('the overview lists paid requests and hides unpaid checkout holds', function () {
    $paid = studioBooking('2026-12-03', '09:00');
    $unpaid = studioBooking('2026-12-04', '09:00', paid: false);

    $this->actingAs(asStylist())->get(route('studio.overview'))
        ->assertOk()
        ->assertSee('New booking requests')
        ->assertSee('Ama Mensah')
        ->assertSee(route('studio.bookings.accept', $paid), false)
        ->assertDontSee(route('studio.bookings.accept', $unpaid), false);

    $this->get(route('studio.bookings.show', $unpaid))->assertForbidden();
});

test('a stylist accepts a paid request and the customer is told', function () {
    $booking = studioBooking();

    $this->actingAs(asStylist())->post(route('studio.bookings.accept', $booking))
        ->assertRedirect()->assertSessionHas('status');

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Confirmed)
        ->and($booking->confirmed_at)->not->toBeNull()
        ->and($booking->slots()->count())->toBe(6);

    Notification::assertSentTo(new AnonymousNotifiable, BookingStatusChanged::class,
        fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'ama@example.com' && $n->booking->is($booking));

    // The customer's ticket now says it is confirmed.
    $this->actingAs($this->customer)->get(route('bookings.show', $booking))->assertSee('Booking confirmed');
});

test('declining frees the time, records the reason and owes a refund', function () {
    $booking = studioBooking();

    $this->actingAs(asStylist())->post(route('studio.bookings.decline', $booking), ['reason' => 'Fully booked that day'])
        ->assertRedirect();

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Declined)
        ->and($booking->cancel_reason)->toBe('Declined by the stylist: Fully booked that day')
        ->and($booking->slots()->count())->toBe(0)
        ->and($booking->refundDue())->toBe($booking->amount_paid)
        ->and($booking->refundDue())->toBeGreaterThan(0);

    // The same time can be booked again.
    expect(studioBooking()->status)->toBe(BookingStatus::Pending);

    $this->actingAs($this->customer)->get(route('bookings.show', $booking))
        ->assertSee('Request declined')->assertSee('Fully booked that day')->assertSee('will be refunded');
});

test('a stylist cannot touch another stylist\'s booking', function () {
    $booking = studioBooking();

    $this->actingAs($this->other->user)->post(route('studio.bookings.accept', $booking))->assertForbidden();
    $this->actingAs($this->other->user)->post(route('studio.bookings.decline', $booking))->assertForbidden();
    $this->actingAs($this->other->user)->get(route('studio.bookings.show', $booking))->assertForbidden();

    expect($booking->fresh()->status)->toBe(BookingStatus::Pending);
});

test('customers and guests cannot reach the studio actions', function () {
    $booking = studioBooking();

    $this->actingAs($this->customer)->post(route('studio.bookings.accept', $booking))->assertForbidden();
    auth()->logout();
    $this->post(route('studio.bookings.accept', $booking))->assertRedirect(route('login'));

    expect($booking->fresh()->status)->toBe(BookingStatus::Pending);
});

test('status changes follow the rules', function () {
    $booking = studioBooking();
    $this->actingAs(asStylist());

    // A request cannot be completed or cancelled; a confirmed booking cannot be accepted again.
    $this->post(route('studio.bookings.complete', $booking))->assertSessionHas('status', 'Only confirmed appointments that have started can be marked complete.');
    $this->post(route('studio.bookings.accept', $booking));
    $this->post(route('studio.bookings.accept', $booking))->assertSessionHas('status', 'Only new paid requests can be accepted.');
    expect($booking->fresh()->status)->toBe(BookingStatus::Confirmed);

    // Not started yet: cannot complete. Cancelling needs a message.
    $this->post(route('studio.bookings.complete', $booking))->assertSessionHas('status', 'Only confirmed appointments that have started can be marked complete.');
    $this->post(route('studio.bookings.cancel', $booking), ['reason' => ''])->assertSessionHasErrors('reason');

    // Once the appointment has started it can be completed, and no longer cancelled.
    Carbon::setTestNow('2026-12-03 12:30');
    $this->post(route('studio.bookings.cancel', $booking), ['reason' => 'Unwell'])->assertSessionHas('status', 'Only confirmed appointments that have not started can be cancelled.');
    $this->post(route('studio.bookings.complete', $booking))->assertSessionHas('status', 'Marked as completed.');

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Completed)->and($booking->completed_at)->not->toBeNull();
});

test('a stylist can cancel a confirmed appointment that has not started', function () {
    $booking = studioBooking();
    $this->actingAs(asStylist())->post(route('studio.bookings.accept', $booking));

    $this->post(route('studio.bookings.cancel', $booking), ['reason' => 'I am unwell'])->assertSessionHasNoErrors();

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Cancelled)
        ->and($booking->cancel_reason)->toBe('Cancelled by the stylist: I am unwell')
        ->and($booking->slots()->count())->toBe(0);
});

test('a request whose time has passed can only be declined', function () {
    $booking = studioBooking();
    Carbon::setTestNow('2026-12-04 10:00');

    $this->actingAs(asStylist())->post(route('studio.bookings.accept', $booking))
        ->assertSessionHas('status', 'This appointment time has already passed.');
    expect($booking->fresh()->status)->toBe(BookingStatus::Pending);
});

test('the bookings list filters by tab', function () {
    $request = studioBooking('2026-12-03', '09:00');
    $confirmed = studioBooking('2026-12-04', '09:00');
    $declined = studioBooking('2026-12-04', '13:00');
    $this->actingAs(asStylist());
    $this->post(route('studio.bookings.accept', $confirmed));
    $this->post(route('studio.bookings.decline', $declined));

    $this->get(route('studio.bookings.index'))->assertOk()->assertSee($request->reference)->assertDontSee($confirmed->reference);
    $this->get(route('studio.bookings.index', ['tab' => 'upcoming']))->assertSee($confirmed->reference)->assertDontSee($request->reference);
    $this->get(route('studio.bookings.index', ['tab' => 'closed']))->assertSee($declined->reference)->assertDontSee($confirmed->reference);
    $this->get(route('studio.bookings.index', ['tab' => 'all']))->assertSee($request->reference)->assertSee($confirmed->reference)->assertSee($declined->reference);
});

test('earnings count completed bookings after commission', function () {
    $done = studioBooking('2026-12-03', '09:00');
    $lined = studioBooking('2026-12-04', '09:00');
    $this->actingAs(asStylist());
    $this->post(route('studio.bookings.accept', $done));
    $this->post(route('studio.bookings.accept', $lined));
    Carbon::setTestNow('2026-12-03 13:00');
    $this->post(route('studio.bookings.complete', $done));

    $done->refresh();
    $this->get(route('studio.earnings'))->assertOk()
        ->assertSee(money($done->stylist_earnings))
        ->assertSee(money($done->commission_amount))
        ->assertSee('Earned')
        ->assertSee('Lined up');

    expect($done->stylist_earnings)->toBe($done->subtotal - $done->commission_amount + $done->travel_fee);
});

test('the sidebar shows how many requests are waiting', function () {
    studioBooking('2026-12-03', '09:00');
    studioBooking('2026-12-04', '09:00');

    $this->actingAs(asStylist())->get(route('studio.availability'))->assertSee('2 new requests');
});
