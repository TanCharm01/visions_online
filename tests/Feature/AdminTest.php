<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: tests/Feature/AdminTest.php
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
use App\Models\Payout;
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

    $this->admin = User::factory()->admin()->create();
    $this->stylist = Stylist::factory()->withHours([4, 5], '09:00', '18:00')->create(['area' => 'Oxon Hill', 'business_name' => 'Braids by Naa']);
    $this->service = Service::factory()->for($this->stylist)->create(['name' => 'Knotless Braids', 'price' => 25000, 'duration_min' => 180]);
    $this->customer = User::factory()->customer()->create();
});

afterEach(fn () => Carbon::setTestNow());

/** A booking for $this->stylist; $payment 'deposit', 'full' or null for an unpaid hold. */
function adminBooking(string $date = '2026-12-03', string $time = '09:00', ?string $payment = 'deposit'): Booking
{
    $quote = Quote::fromInput(test()->stylist, ['service' => test()->service->id, 'length' => 'shoulder', 'mode' => 'studio', 'date' => $date, 'time' => $time]);
    $booking = app(BookingService::class)->create(test()->customer, $quote, [
        'contact_name' => 'Ama Mensah', 'contact_email' => 'ama@example.com', 'contact_phone' => '(301) 555-0102',
    ]);

    if ($payment) {
        $booking->forceFill([
            'payment_status' => $payment === 'full' ? PaymentStatus::PaidInFull : PaymentStatus::DepositPaid,
            'amount_paid' => $payment === 'full' ? $booking->total : $booking->amount_due_now,
            'expires_at' => null,
        ])->save();
    }

    return $booking->fresh();
}

function completed(Booking $booking): Booking
{
    $booking->forceFill(['status' => BookingStatus::Completed, 'completed_at' => now()])->save();

    return $booking->fresh();
}

test('every admin page opens', function (string $route) {
    adminBooking();

    $this->actingAs($this->admin)->get(route($route))->assertOk()->assertSee('Braids by Naa');
})->with(['admin.overview', 'admin.providers.index', 'admin.bookings.index']);

test('customers and stylists cannot reach admin pages or actions', function () {
    $booking = adminBooking();

    foreach ([$this->customer, $this->stylist->user] as $user) {
        $this->actingAs($user)->get(route('admin.bookings.index'))->assertForbidden();
        $this->actingAs($user)->patch(route('admin.bookings.update', $booking), ['status' => 'cancelled', 'payment_status' => 'refunded'])->assertForbidden();
        $this->actingAs($user)->post(route('admin.providers.toggle', $this->stylist))->assertForbidden();
        $this->actingAs($user)->post(route('admin.payouts.store', $this->stylist))->assertForbidden();
    }

    expect($booking->fresh()->status)->toBe(BookingStatus::Pending)
        ->and($this->stylist->fresh()->is_active)->toBeTrue();
});

test('the overview totals paid bookings this month and leaves out unpaid and cancelled ones', function () {
    $paid = adminBooking('2026-12-03', '09:00', 'full');
    adminBooking('2026-12-04', '09:00', null);
    $cancelled = adminBooking('2026-12-03', '14:00', 'deposit');
    app(BookingService::class)->cancel($cancelled, 'Changed plans.');

    $this->actingAs($this->admin)->get(route('admin.overview'))
        ->assertOk()
        ->assertViewHas('value', $paid->total)
        ->assertViewHas('revenue', $paid->commission_amount + $paid->booking_fee)
        ->assertViewHas('count', 1);
});

test('the admin changes a commission rate, within limits', function () {
    $this->actingAs($this->admin)->patch(route('admin.providers.update', $this->stylist), ['commission_rate' => '12.5'])
        ->assertRedirect()->assertSessionHas('status');
    expect((string) $this->stylist->fresh()->commission_rate)->toBe('12.50');

    $this->patch(route('admin.providers.update', $this->stylist), ['commission_rate' => '80'])
        ->assertSessionHasErrors('commission_rate', null, 'provider_'.$this->stylist->id);
    expect((string) $this->stylist->fresh()->commission_rate)->toBe('12.50');
});

test('a hidden stylist cannot be found or booked, then can again', function () {
    $this->actingAs($this->admin)->post(route('admin.providers.toggle', $this->stylist));
    expect($this->stylist->fresh()->is_active)->toBeFalse();

    $this->actingAs($this->customer)->get(route('stylists.show', $this->stylist))->assertNotFound();

    $this->actingAs($this->admin)->post(route('admin.providers.toggle', $this->stylist));
    $this->actingAs($this->customer)->get(route('stylists.show', $this->stylist))->assertOk();
});

test('the admin cancels a booking: the time is freed and the client is told', function () {
    $booking = adminBooking();
    expect($booking->slots()->count())->toBe(6);

    $this->actingAs($this->admin)->patch(route('admin.bookings.update', $booking), ['status' => 'cancelled', 'payment_status' => 'deposit_paid'])
        ->assertRedirect()->assertSessionHas('status', "{$booking->reference} updated.");

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Cancelled)
        ->and($booking->cancel_reason)->toBe('Cancelled by Visions.')
        ->and($booking->slots()->count())->toBe(0)
        ->and($booking->refundDue())->toBe($booking->amount_paid);

    Notification::assertSentTo(new AnonymousNotifiable, BookingStatusChanged::class, fn ($n) => $n->booking->is($booking));

    // Recording the refund clears it.
    $this->patch(route('admin.bookings.update', $booking), ['status' => 'cancelled', 'payment_status' => 'refunded']);
    expect($booking->fresh()->refundDue())->toBe(0);
});

test('bringing a cancelled booking back claims its time, unless someone else took it', function () {
    $booking = adminBooking('2026-12-03', '09:00');
    app(BookingService::class)->cancel($booking, 'Changed plans.');

    $this->actingAs($this->admin)->patch(route('admin.bookings.update', $booking), ['status' => 'confirmed', 'payment_status' => 'deposit_paid']);
    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Confirmed)
        ->and($booking->cancel_reason)->toBeNull()
        ->and($booking->slots()->count())->toBe(6);

    // Cancel again, let another client take 10:00, then try to bring it back.
    app(BookingService::class)->cancel($booking, 'Changed plans.');
    adminBooking('2026-12-03', '10:00');

    $this->patch(route('admin.bookings.update', $booking), ['status' => 'confirmed', 'payment_status' => 'deposit_paid'])
        ->assertSessionHas('status', fn ($m) => str_contains($m, 'Another booking now holds that time'));
    expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled)
        ->and($booking->slots()->count())->toBe(0);
});

test('a bad status value is rejected', function () {
    $booking = adminBooking();

    $this->actingAs($this->admin)->patch(route('admin.bookings.update', $booking), ['status' => 'teleported', 'payment_status' => 'paid_in_full'])
        ->assertSessionHasErrors('status');
});

test('payouts: what is due, marking it paid, and locking paid-out bookings', function () {
    $full = completed(adminBooking('2026-12-03', '09:00', 'full'));
    $deposit = completed(adminBooking('2026-12-03', '13:00', 'deposit'));
    adminBooking('2026-12-04', '09:00', 'full'); // confirmed but not completed: not due yet

    $expected = $full->payoutDue() + $deposit->payoutDue();
    // Paid in full: Visions holds everything and keeps its cut.
    expect($full->payoutDue())->toBe($full->total - $full->commission_amount - $full->booking_fee)
        // Online + on the day − platform cut is the stylist's full earnings.
        ->and($deposit->payoutDue() + ($deposit->total - $deposit->amount_paid))->toBe($deposit->stylist_earnings);

    $this->actingAs($this->admin)->get(route('admin.payouts.index'))
        ->assertOk()->assertSee('Braids by Naa')->assertSee(money($expected));

    $this->post(route('admin.payouts.store', $this->stylist), ['note' => 'Zelle 1234'])
        ->assertRedirect()->assertSessionHas('status', 'Recorded a payout of '.money($expected).' to Braids by Naa.');

    $payout = Payout::sole();
    expect($payout->amount)->toBe($expected)
        ->and($payout->booking_count)->toBe(2)
        ->and($payout->paid_by)->toBe($this->admin->id)
        ->and($payout->note)->toBe('Zelle 1234')
        ->and($full->fresh()->payout_id)->toBe($payout->id);

    // Nothing left to pay, so a second click records nothing.
    $this->post(route('admin.payouts.store', $this->stylist))->assertSessionHas('status', 'There is nothing to pay Braids by Naa right now.');
    expect(Payout::count())->toBe(1);

    // A paid-out booking can no longer be changed.
    $this->patch(route('admin.bookings.update', $full), ['status' => 'cancelled', 'payment_status' => 'refunded'])
        ->assertSessionHas('status', fn ($m) => str_contains($m, 'already paid out'));
    expect($full->fresh()->status)->toBe(BookingStatus::Completed);
});

test('refunded completed bookings are not paid out', function () {
    $booking = completed(adminBooking('2026-12-03', '09:00', 'full'));
    $booking->forceFill(['payment_status' => PaymentStatus::Refunded])->save();

    $this->actingAs($this->admin)->post(route('admin.payouts.store', $this->stylist))
        ->assertSessionHas('status', 'There is nothing to pay Braids by Naa right now.');
});

test('bookings can be searched and filtered', function () {
    $booking = adminBooking();
    adminBooking('2026-12-04', '09:00', null);

    $this->actingAs($this->admin)->get(route('admin.bookings.index', ['tab' => 'unpaid']))
        ->assertOk()->assertViewHas('bookings', fn ($p) => $p->total() === 1);

    $this->get(route('admin.bookings.index', ['q' => $booking->reference]))
        ->assertViewHas('bookings', fn ($p) => $p->total() === 1 && $p->first()->is($booking));
});
