<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: tests/Feature/BookingTest.php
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

use App\Booking\BookingService;
use App\Booking\PriceCalculator;
use App\Booking\Quote;
use App\Booking\SlotUnavailable;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Livewire\BookingCard;
use App\Models\Booking;
use App\Models\Service;
use App\Models\Stylist;
use App\Models\User;
use App\Services\SlotGenerator;
use Database\Seeders\BookingsSeeder;
use Database\Seeders\DemoAccountsSeeder;
use Database\Seeders\StylistsSeeder;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    Carbon::setTestNow('2026-12-02 10:00'); // a Wednesday

    // Works Thursdays 9:00 to 18:00, studio and house calls (travel $25, Oxon Hill and National Harbor).
    $this->stylist = Stylist::factory()->houseCalls(2500, 'Oxon Hill, National Harbor')->withHours([4], '09:00', '18:00')->create(['area' => 'Oxon Hill']);
    $this->service = Service::factory()->for($this->stylist)->create(['name' => 'Knotless Braids', 'price' => 25000, 'duration_min' => 180]);
    $this->beads = $this->service->addons()->create(['name' => 'Beads', 'price' => 1500]);
    $this->customer = User::factory()->customer()->create(['name' => 'Ama Mensah', 'phone' => '(301) 555-0102']);
});

afterEach(fn () => Carbon::setTestNow());

/** Checkout form fields for a 3-hour Knotless booking on Thursday 3 Dec. */
function bookingForm(array $overrides = []): array
{
    return array_merge([
        'service' => test()->service->id,
        'length' => 'shoulder',
        'mode' => 'studio',
        'date' => '2026-12-03',
        'time' => '09:00',
        'contact_name' => 'Ama Mensah',
        'contact_email' => 'ama@example.com',
        'contact_phone' => '(301) 555-0102',
    ], $overrides);
}

function book(User $customer, array $overrides = [])
{
    return test()->actingAs($customer)->post(route('bookings.store', test()->stylist), bookingForm($overrides));
}

/*
| Pricing
*/

test('prices follow the prototype: subtotal, booking fee, travel, deposit, commission and earnings', function () {
    $quote = Quote::fromInput($this->stylist, [
        'service' => $this->service->id, 'length' => 'mid-back', 'addons' => [$this->beads->id], 'mode' => 'house_call',
    ]);
    $price = app(PriceCalculator::class)->price($quote);

    // 250 + 25 (mid-back) + 15 (beads) = 290; fee 5% = 14.50; travel 25; total 329.50
    expect($price->subtotal)->toBe(29000)
        ->and($price->bookingFee)->toBe(1450)
        ->and($price->travelFee)->toBe(2500)
        ->and($price->total)->toBe(32950)
        ->and($price->deposit)->toBe(9885)                // 30% of the total
        ->and($price->commission)->toBe(4350)             // 15% of the subtotal
        ->and($price->stylistEarnings)->toBe(27150)       // subtotal - commission + travel
        ->and($price->platformRevenue())->toBe(5800)      // commission + booking fee
        ->and($quote->minutes())->toBe(210);              // 3 hrs + 30 min for mid-back
});

test('a quote refuses things this stylist does not offer', function (array $input) {
    expect(fn () => Quote::fromInput($this->stylist, array_merge([
        'service' => $this->service->id, 'length' => 'shoulder', 'mode' => 'studio',
    ], $input)))->toThrow(InvalidArgumentException::class);
})->with([
    'another stylist\'s service' => [fn () => ['service' => Service::factory()->create()->id]],
    'a hidden service' => [fn () => ['service' => Service::factory()->for(test()->stylist)->hidden()->create()->id]],
    'an add-on of another service' => [fn () => ['addons' => [Service::factory()->create()->addons()->create(['name' => 'X', 'price' => 1])->id]]],
    'an unknown length' => [['length' => 'floor']],
    'an unknown mode' => [['mode' => 'drive-through']],
    'a made-up date' => [['date' => '2026-02-31', 'time' => '09:00']],
]);

test('house calls are refused when the stylist only works at her studio', function () {
    $studioOnly = Stylist::factory()->withService()->create();

    expect(fn () => Quote::fromInput($studioOnly, [
        'service' => $studioOnly->services()->first()->id, 'length' => 'shoulder', 'mode' => 'house_call',
    ]))->toThrow(InvalidArgumentException::class);
});

/*
| Booking card and checkout
*/

test('the booking card needs a time, then opens checkout with the quote', function () {
    Livewire::actingAs($this->customer)->test(BookingCard::class, ['stylist' => $this->stylist])
        ->call('continueToBooking')
        ->assertSet('error', 'Pick a date and start time on the calendar.')
        ->dispatch('slot-picked', date: '2026-12-03', time: '09:00')
        ->call('toggleAddon', $this->beads->id)
        ->call('continueToBooking')
        ->assertRedirect(route('bookings.create', [
            'stylist' => $this->stylist, 'service' => $this->service->id, 'length' => 'mid-back',
            'addons' => [$this->beads->id], 'mode' => 'studio', 'date' => '2026-12-03', 'time' => '09:00',
        ]));
});

test('stylists and admins are told to book with a customer account', function () {
    Livewire::actingAs(User::factory()->admin()->create())->test(BookingCard::class, ['stylist' => $this->stylist])
        ->dispatch('slot-picked', date: '2026-12-03', time: '09:00')
        ->call('continueToBooking')
        ->assertSet('error', fn ($e) => str_contains($e, 'customer account'))
        ->assertNoRedirect();
});

test('guests are sent to log in before checkout', function () {
    $this->get(route('bookings.create', ['stylist' => $this->stylist, ...bookingForm()]))->assertRedirect(route('login'));
});

test('checkout shows the summary for an open time and turns away a closed one', function () {
    $this->actingAs($this->customer)
        ->get(route('bookings.create', ['stylist' => $this->stylist, 'service' => $this->service->id, 'length' => 'shoulder', 'mode' => 'studio', 'date' => '2026-12-03', 'time' => '09:00']))
        ->assertOk()
        ->assertSee('Confirm your booking')
        ->assertSee('Thursday 3 December')
        ->assertSee('$262.50'); // 250 + 5% booking fee

    $this->actingAs($this->customer)
        ->get(route('bookings.create', ['stylist' => $this->stylist, 'service' => $this->service->id, 'length' => 'shoulder', 'mode' => 'studio', 'date' => '2026-12-04', 'time' => '09:00']))
        ->assertRedirect(route('stylists.show', ['stylist' => $this->stylist, 'tab' => 'availability']));
});

test('a customer books a time: the booking is saved with its prices and holds the time', function () {
    book($this->customer, ['addons' => [$this->beads->id], 'length' => 'mid-back'])
        ->assertRedirect();

    $booking = Booking::sole();
    expect($booking->customer_id)->toBe($this->customer->id)
        ->and($booking->reference)->toMatch('/^VBB-[23456789ABCDEFGHJKMNPQRSTVWXYZ]{8}$/')
        ->and($booking->status)->toBe(BookingStatus::Pending)
        ->and($booking->payment_status)->toBe(PaymentStatus::Unpaid)
        ->and($booking->starts_at->format('Y-m-d H:i'))->toBe('2026-12-03 09:00')
        ->and($booking->ends_at->format('H:i'))->toBe('12:30')
        ->and($booking->subtotal)->toBe(29000)
        ->and($booking->total)->toBe(30450)
        ->and($booking->amount_due_now)->toBe(9135)
        ->and($booking->addons->pluck('name')->all())->toBe(['Beads'])
        ->and($booking->slots()->count())->toBe(7) // 9:00 … 12:00, seven 30-minute blocks
        ->and($booking->expires_at->format('H:i'))->toBe('10:15');

    $this->get(route('bookings.show', $booking))->assertOk()->assertSee($booking->reference)->assertSee('Awaiting payment');
});

test('house calls need an address in one of the stylist\'s areas', function () {
    book($this->customer, ['mode' => 'house_call'])->assertSessionHasErrors(['address_line', 'address_area']);
    book($this->customer, ['mode' => 'house_call', 'address_line' => '12 Palm St', 'address_area' => 'Alexandria'])->assertSessionHasErrors('address_area');
    book($this->customer, ['mode' => 'house_call', 'address_line' => '12 Palm St', 'address_area' => 'National Harbor'])->assertSessionHasNoErrors();

    expect(Booking::sole()->travel_fee)->toBe(2500)->and(Booking::sole()->address_area)->toBe('National Harbor');
});

/*
| Double booking
*/

test('the same time cannot be booked twice', function () {
    book($this->customer)->assertRedirect();
    book(User::factory()->customer()->create())
        ->assertRedirect(route('stylists.show', ['stylist' => $this->stylist, 'tab' => 'availability']))
        ->assertSessionHas('status', fn ($m) => str_contains($m, 'no longer') || str_contains($m, 'just taken'));

    expect(Booking::count())->toBe(1);
});

test('an overlapping time is refused, and the first free time after it is offered', function () {
    book($this->customer, ['time' => '09:00'])->assertRedirect(); // 9:00 to 12:00

    $slots = app(SlotGenerator::class);
    $this->stylist->load('weeklyHours', 'blockedDates');
    expect($slots->startTimes($this->stylist, Carbon::parse('2026-12-03'), 180))->toBe(['12:00', '13:00', '14:00', '15:00']);

    book(User::factory()->customer()->create(), ['time' => '11:00'])->assertSessionHas('status');
    book(User::factory()->customer()->create(), ['time' => '12:00'])->assertSessionHasNoErrors()->assertSessionMissing('errors');

    expect(Booking::count())->toBe(2);
});

test('the database lock stops an overlap even if the availability check is fooled', function () {
    app(BookingService::class)->create($this->customer, Quote::fromInput($this->stylist, [
        'service' => $this->service->id, 'length' => 'shoulder', 'mode' => 'studio', 'date' => '2026-12-03', 'time' => '09:00',
    ]), bookingForm());

    // Pretend a second request checked availability before the first one saved.
    $this->mock(SlotGenerator::class)->shouldReceive('startTimes')->andReturn(['10:00']);
    $service = app(BookingService::class);

    expect(fn () => $service->create(User::factory()->customer()->create(), Quote::fromInput($this->stylist, [
        'service' => $this->service->id, 'length' => 'shoulder', 'mode' => 'studio', 'date' => '2026-12-03', 'time' => '10:00',
    ]), bookingForm()))->toThrow(SlotUnavailable::class);

    expect(Booking::count())->toBe(1);
});

/*
| Cancelling and expiry
*/

test('cancelling frees the time for someone else', function () {
    book($this->customer)->assertRedirect();
    $booking = Booking::sole();

    $this->actingAs($this->customer)->post(route('bookings.cancel', $booking))->assertRedirect(route('account', ['tab' => 'upcoming']));

    expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled)
        ->and($booking->slots()->count())->toBe(0);

    book(User::factory()->customer()->create())->assertSessionHasNoErrors();
    expect(Booking::where('status', 'pending')->count())->toBe(1);
});

test('an unpaid hold gives its time back after the payment window', function () {
    book($this->customer)->assertRedirect();

    Carbon::setTestNow('2026-12-02 10:16');
    book(User::factory()->customer()->create())->assertRedirect();

    expect(Booking::where('status', 'pending')->count())->toBe(1)
        ->and(Booking::where('customer_id', $this->customer->id)->sole()->status)->toBe(BookingStatus::Cancelled);
});

test('customers only see and cancel their own bookings', function () {
    book($this->customer)->assertRedirect();
    $booking = Booking::sole();
    $other = User::factory()->customer()->create();

    $this->actingAs($other)->get(route('bookings.show', $booking))->assertForbidden();
    $this->actingAs($other)->post(route('bookings.cancel', $booking))->assertForbidden();
    $this->actingAs($this->stylist->user)->get(route('bookings.show', $booking))->assertForbidden(); // customer area only

    expect($booking->fresh()->status)->toBe(BookingStatus::Pending);
});

test('the account lists upcoming and previous bookings', function () {
    book($this->customer)->assertRedirect();
    $booking = Booking::sole();

    $this->actingAs($this->customer)->get(route('account'))
        ->assertOk()->assertSee($booking->reference)->assertSee('Awaiting payment')->assertSee('Cancel this appointment?');

    $this->actingAs($this->customer)->post(route('bookings.cancel', $booking));
    $this->actingAs($this->customer)->get(route('account'))->assertSee('No upcoming appointments yet.');
    $this->actingAs($this->customer)->get(route('account', ['tab' => 'previous']))->assertSee($booking->reference)->assertSee('Cancelled');
});

test('the demo seeder gives Ama upcoming and past bookings that hold their time', function () {
    Carbon::setTestNow();
    $this->seed([DemoAccountsSeeder::class, StylistsSeeder::class, BookingsSeeder::class]);
    $ama = User::where('email', 'ama@visions.test')->sole();

    expect($ama->bookings()->upcoming()->count())->toBe(2)
        ->and($ama->bookings()->where('status', 'completed')->count())->toBe(1)
        ->and(Booking::where('reference', 'VBB-21418')->sole()->slots()->count())->toBeGreaterThan(0);

    $this->seed(BookingsSeeder::class); // safe to run again
    expect(Booking::count())->toBe(7);
});

test('a double click on Continue to payment makes one booking and goes on to pay for it', function () {
    $input = ['service' => $this->service->id, 'length' => 'shoulder', 'mode' => 'studio', 'date' => '2026-12-03', 'time' => '09:00',
        'contact_name' => 'Ama Mensah', 'contact_email' => 'ama@example.com', 'contact_phone' => '(301) 555-0102'];

    $first = $this->actingAs($this->customer)->post(route('bookings.store', $this->stylist), $input);
    $second = $this->actingAs($this->customer)->post(route('bookings.store', $this->stylist), $input);

    $booking = Booking::sole();
    $first->assertRedirect(route('payments.create', $booking));
    $second->assertRedirect(route('payments.create', $booking));
});
