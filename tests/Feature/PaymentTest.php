<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: tests/Feature/PaymentTest.php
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
use App\Booking\Quote;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Stylist;
use App\Models\User;
use App\Notifications\BookingRequested;
use App\Notifications\PaymentReceived;
use App\Payments\PaymentService;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Carbon::setTestNow('2026-12-02 10:00'); // a Wednesday
    Notification::fake();
    config(['visions.payments.gateway' => 'simulated']);

    $this->stylist = Stylist::factory()->withHours([4], '09:00', '18:00')->create();
    $this->service = Service::factory()->for($this->stylist)->create(['name' => 'Knotless Braids', 'price' => 20000, 'duration_min' => 180]);
    $this->customer = User::factory()->customer()->create(['name' => 'Ama Mensah']);
    // $200 + 5% booking fee = $210 total; 30% deposit = $63.
    $this->booking = newBooking($this->customer);
});

afterEach(fn () => Carbon::setTestNow());

function newBooking(User $customer, string $time = '09:00'): Booking
{
    $quote = Quote::fromInput(test()->stylist, [
        'service' => test()->service->id, 'length' => 'shoulder', 'mode' => 'studio', 'date' => '2026-12-03', 'time' => $time,
    ]);

    return app(BookingService::class)->create($customer, $quote, [
        'contact_name' => $customer->name, 'contact_email' => 'ama@example.com', 'contact_phone' => '(301) 555-0102',
    ]);
}

function payCard(array $overrides = [])
{
    return test()->actingAs(test()->customer)->post(route('payments.store', test()->booking), array_merge([
        'option' => 'deposit', 'method' => 'card',
        'card_name' => 'Ama Mensah', 'card_number' => '4242 4242 4242 4242', 'card_expiry' => '12 / 28', 'card_cvc' => '123',
    ], $overrides));
}

/** Stripe-Signature header for a payload, signed like Stripe does. */
function stripeSignature(string $payload, ?int $at = null, string $secret = 'whsec_test'): string
{
    $at ??= now()->getTimestamp();

    return 't='.$at.',v1='.hash_hmac('sha256', $at.'.'.$payload, $secret);
}

function useStripe(): void
{
    config([
        'visions.payments.gateway' => 'stripe',
        'services.stripe.secret' => 'sk_test_fake',
        'services.stripe.webhook_secret' => 'whsec_test',
    ]);
}

function stripeSession(Payment $payment, array $overrides = []): array
{
    return array_merge([
        'id' => $payment->reference,
        'object' => 'checkout.session',
        'status' => 'complete',
        'payment_status' => 'paid',
        'amount_total' => $payment->amount,
        'currency' => 'usd',
        'metadata' => ['booking' => $payment->booking->reference, 'payment' => (string) $payment->id],
    ], $overrides);
}

/** Start a Stripe payment against a faked Stripe API and return the pending Payment. */
function startStripePayment(string $method = 'card', string $option = 'deposit'): Payment
{
    Http::fake(['api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_test_123', 'url' => 'https://checkout.stripe.com/c/pay/cs_test_123', 'status' => 'open', 'payment_status' => 'unpaid'])]);

    test()->actingAs(test()->customer)
        ->post(route('payments.store', test()->booking), ['option' => $option, 'method' => $method])
        ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_123');

    return Payment::sole();
}

/*
| The payment step
*/

test('checkout goes on to the payment step, which offers the deposit or the full amount', function () {
    $this->actingAs($this->customer)->get(route('payments.create', $this->booking))
        ->assertOk()
        ->assertSee('Pay booking deposit')
        ->assertSee('$63')       // 30% of $210
        ->assertSee('$210')
        ->assertSee('Cash App Pay')
        ->assertSee('Simulated payment');
});

test('only the customer can pay, and only while the booking is waiting for payment', function () {
    $this->actingAs(User::factory()->customer()->create())->get(route('payments.create', $this->booking))->assertForbidden();
    $this->actingAs(User::factory()->customer()->create())->post(route('payments.store', $this->booking), ['option' => 'full', 'method' => 'card'])->assertForbidden();

    payCard()->assertRedirect(route('bookings.show', $this->booking));
    $paid = $this->booking->fresh()->amount_paid;
    payCard()->assertRedirect(route('bookings.show', $this->booking))->assertSessionHas('status', 'This booking is already paid. Nothing more was charged.'); // Back + Pay again
    expect($this->booking->fresh()->amount_paid)->toBe($paid)->and($this->booking->payments()->count())->toBe(1);
    $this->actingAs($this->customer)->get(route('payments.create', $this->booking))->assertRedirect(route('bookings.show', $this->booking));
});

/*
| Simulated gateway
*/

test('a simulated card deposit marks the booking paid and tells the stylist and the customer', function () {
    payCard()->assertRedirect(route('bookings.show', $this->booking))->assertSessionHas('status');

    $booking = $this->booking->fresh();
    $payment = Payment::sole();
    expect($booking->payment_status)->toBe(PaymentStatus::DepositPaid)
        ->and($booking->amount_paid)->toBe(6300)
        ->and($booking->balanceDue())->toBe(14700)
        ->and($booking->expires_at)->toBeNull()
        ->and($booking->status)->toBe(BookingStatus::Pending) // now waiting for the stylist
        ->and($payment->status)->toBe(Payment::SUCCESS)
        ->and($payment->method)->toBe('card')
        ->and($payment->gateway_payload)->toBe(['simulated' => true, 'method' => 'card', 'card_last4' => '4242'])
        ->and(json_encode($payment->getAttributes()))->not->toContain('4242424242424242');

    Notification::assertSentTo($this->stylist->user, BookingRequested::class);
    Notification::assertSentTo(new AnonymousNotifiable, PaymentReceived::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'ama@example.com');
});

test('paying in full leaves nothing to pay on the day', function () {
    payCard(['option' => 'full'])->assertRedirect();

    expect($this->booking->fresh())
        ->payment_status->toBe(PaymentStatus::PaidInFull)
        ->amount_paid->toBe(21000);
    expect($this->booking->fresh()->balanceDue())->toBe(0);
});

test('a bad card number is refused and never flashed back to the form', function () {
    payCard(['card_number' => '4242 4242 4242 4241', 'card_cvc' => '12'])
        ->assertSessionHasErrors(['card_number', 'card_cvc'])
        ->assertSessionMissing('_old_input.card_number')
        ->assertSessionMissing('_old_input.card_cvc');

    payCard(['card_expiry' => '01 / 26'])->assertSessionHasErrors('card_expiry'); // January 2026 has passed

    expect(Payment::count())->toBe(0)->and($this->booking->fresh()->isAwaitingPayment())->toBeTrue();
});

test('Cash App Pay (simulated) needs a $Cashtag and then pays', function () {
    $this->actingAs($this->customer)->post(route('payments.store', $this->booking), ['option' => 'deposit', 'method' => 'cashapp', 'cashtag' => 'not a tag'])
        ->assertSessionHasErrors('cashtag');

    $this->actingAs($this->customer)->post(route('payments.store', $this->booking), ['option' => 'deposit', 'method' => 'cashapp', 'cashtag' => '$AmaMensah'])
        ->assertRedirect(route('bookings.show', $this->booking));

    expect(Payment::sole())->method->toBe('cashapp')->status->toBe(Payment::SUCCESS)
        ->and(Payment::sole()->methodLabel())->toBe('Cash App Pay');
});

test('when the hold has run out the customer is sent to pick a time again', function () {
    Carbon::setTestNow('2026-12-02 10:16');

    payCard()->assertRedirect(route('stylists.show', ['stylist' => $this->stylist, 'tab' => 'availability']));
    expect($this->booking->fresh()->status)->toBe(BookingStatus::Cancelled)->and(Payment::count())->toBe(0);
});

test('the scheduled command releases expired holds', function () {
    Carbon::setTestNow('2026-12-02 10:16');

    $this->artisan('bookings:release-holds')->expectsOutputToContain('Released 1')->assertSuccessful();
    expect($this->booking->fresh()->status)->toBe(BookingStatus::Cancelled)->and($this->booking->slots()->count())->toBe(0);
});

/*
| Stripe
*/

test('Stripe: the customer is sent to Stripe Checkout for exactly the amount due', function () {
    useStripe();
    $payment = startStripePayment('cashapp', 'full');

    Http::assertSent(function (HttpRequest $request) use ($payment) {
        return $request->url() === 'https://api.stripe.com/v1/checkout/sessions'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('sk_test_fake:'))
            && $request['mode'] === 'payment'
            && $request['allowed_payment_method_types'] === ['cashapp']
            && $request['line_items'][0]['price_data']['unit_amount'] === 21000
            && $request['line_items'][0]['price_data']['currency'] === 'usd'
            && $request['metadata']['payment'] === (string) $payment->id
            && str_contains($request['success_url'], '{CHECKOUT_SESSION_ID}');
    });

    expect($payment)->reference->toBe('cs_test_123')->status->toBe(Payment::PENDING)->amount->toBe(21000)
        ->and($this->booking->fresh()->expires_at->format('H:i'))->toBe('10:33'); // held while on Stripe's page
});

test('Stripe: coming back from Checkout is checked with Stripe before the booking is paid', function () {
    useStripe();
    $payment = startStripePayment();

    Http::fake(['api.stripe.com/v1/checkout/sessions/cs_test_123' => Http::response(stripeSession($payment))]);
    $this->actingAs($this->customer)->get(route('payments.stripe.return', ['session_id' => 'cs_test_123']))
        ->assertRedirect(route('bookings.show', $this->booking));

    expect($this->booking->fresh())->payment_status->toBe(PaymentStatus::DepositPaid)->amount_paid->toBe(6300);

    // Coming back twice does not count the money twice.
    $this->actingAs($this->customer)->get(route('payments.stripe.return', ['session_id' => 'cs_test_123']));
    expect($this->booking->fresh()->amount_paid)->toBe(6300);
    Notification::assertSentToTimes($this->stylist->user, BookingRequested::class, 1);
});

test('Stripe: an unpaid or mismatched session does not mark the booking paid', function (array $override) {
    useStripe();
    $payment = startStripePayment();

    Http::fake(['api.stripe.com/v1/checkout/sessions/cs_test_123' => Http::response(stripeSession($payment, $override))]);
    $this->actingAs($this->customer)->get(route('payments.stripe.return', ['session_id' => 'cs_test_123']))
        ->assertRedirect(route('payments.create', $this->booking))
        ->assertSessionHas('payment_error');

    expect($this->booking->fresh()->isAwaitingPayment())->toBeTrue();
})->with([
    'not paid yet' => [['payment_status' => 'unpaid']],
    'wrong amount' => [['amount_total' => 100]],
    'wrong currency' => [['currency' => 'eur']],
    'another payment' => [['metadata' => ['payment' => '999']]],
]);

test('Stripe: another customer cannot use someone else\'s return link', function () {
    useStripe();
    startStripePayment();

    $this->actingAs(User::factory()->customer()->create())->get(route('payments.stripe.return', ['session_id' => 'cs_test_123']))->assertForbidden();
});

test('Stripe: a signed webhook marks the booking paid; return page and webhook count it once', function () {
    useStripe();
    $payment = startStripePayment();

    $payload = json_encode(['id' => 'evt_1', 'type' => 'checkout.session.completed', 'data' => ['object' => stripeSession($payment)]]);
    $this->call('POST', route('webhooks.stripe'), [], [], [], ['HTTP_STRIPE_SIGNATURE' => stripeSignature($payload), 'CONTENT_TYPE' => 'application/json'], $payload)
        ->assertOk();

    expect($this->booking->fresh()->payment_status)->toBe(PaymentStatus::DepositPaid);

    Http::fake(['api.stripe.com/v1/checkout/sessions/cs_test_123' => Http::response(stripeSession($payment))]);
    $this->actingAs($this->customer)->get(route('payments.stripe.return', ['session_id' => 'cs_test_123']));
    expect($this->booking->fresh()->amount_paid)->toBe(6300);
});

test('Stripe: forged, stale or unsigned webhooks are refused', function () {
    useStripe();
    $payment = startStripePayment();
    $payload = json_encode(['id' => 'evt_1', 'type' => 'checkout.session.completed', 'data' => ['object' => stripeSession($payment)]]);

    foreach ([
        stripeSignature($payload, secret: 'whsec_wrong'),
        stripeSignature($payload, now()->subMinutes(10)->getTimestamp()),
        null,
    ] as $header) {
        $this->call('POST', route('webhooks.stripe'), [], [], [], array_filter(['HTTP_STRIPE_SIGNATURE' => $header, 'CONTENT_TYPE' => 'application/json']), $payload)
            ->assertStatus(400);
    }

    expect($this->booking->fresh()->isAwaitingPayment())->toBeTrue();
});

test('Stripe: an expired Checkout Session is recorded as failed', function () {
    useStripe();
    $payment = startStripePayment();
    $payload = json_encode(['id' => 'evt_2', 'type' => 'checkout.session.expired', 'data' => ['object' => stripeSession($payment, ['status' => 'expired', 'payment_status' => 'unpaid'])]]);

    $this->call('POST', route('webhooks.stripe'), [], [], [], ['HTTP_STRIPE_SIGNATURE' => stripeSignature($payload), 'CONTENT_TYPE' => 'application/json'], $payload)->assertOk();

    expect($payment->fresh()->status)->toBe(Payment::FAILED)->and($this->booking->fresh()->isAwaitingPayment())->toBeTrue();
});

test('Stripe: without keys the customer gets a clear message and nothing is charged', function () {
    config(['visions.payments.gateway' => 'stripe', 'services.stripe.secret' => '']);
    Http::fake();

    $this->actingAs($this->customer)->from(route('payments.create', $this->booking))
        ->post(route('payments.store', $this->booking), ['option' => 'deposit', 'method' => 'card'])
        ->assertRedirect(route('payments.create', $this->booking))
        ->assertSessionHas('payment_error', fn ($m) => str_contains($m, 'not set up'));

    Http::assertNothingSent();
    expect(Payment::sole()->status)->toBe(Payment::FAILED);
});

test('a payment that lands after the hold ended takes the time back if it is still free', function () {
    useStripe();
    $payment = startStripePayment();

    Carbon::setTestNow('2026-12-02 10:40');                     // past the extended hold
    app(BookingService::class)->releaseExpiredHolds();
    expect($this->booking->fresh()->status)->toBe(BookingStatus::Cancelled);

    app(PaymentService::class)->markPaid($payment->fresh());
    expect($this->booking->fresh())->status->toBe(BookingStatus::Pending)->payment_status->toBe(PaymentStatus::DepositPaid)
        ->and($this->booking->slots()->count())->toBe(6);
});

test('a late payment for time someone else has taken is flagged for a refund', function () {
    useStripe();
    $payment = startStripePayment();

    Carbon::setTestNow('2026-12-02 10:40');
    app(BookingService::class)->releaseExpiredHolds();
    newBooking(User::factory()->customer()->create()); // takes the same time

    app(PaymentService::class)->markPaid($payment->fresh());
    expect($this->booking->fresh())
        ->status->toBe(BookingStatus::Cancelled)
        ->payment_status->toBe(PaymentStatus::DepositPaid)
        ->cancel_reason->toContain('Refund due');
});

test('the stylist and admins can see a booking but never pay for it', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->post(route('payments.store', $this->booking), ['option' => 'full', 'method' => 'card', 'card_number' => '4242 4242 4242 4242', 'card_expiry' => '12/30', 'card_cvc' => '123', 'card_name' => 'A'])->assertForbidden();
    $this->actingAs($this->booking->stylist->user)->post(route('payments.store', $this->booking), ['option' => 'full', 'method' => 'card'])->assertForbidden();
    expect($this->booking->payments()->count())->toBe(0);
});
