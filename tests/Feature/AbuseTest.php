<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: tests/Feature/AbuseTest.php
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

use App\Enums\BookingStatus;
use App\Livewire\AvailabilityCalendar;
use App\Livewire\BookingCard;
use App\Livewire\FindStylists;
use App\Livewire\Studio\AvailabilityEditor;
use App\Models\Booking;
use App\Models\PortfolioPhoto;
use App\Models\Service;
use App\Models\Stylist;
use App\Models\StylistApplication;
use App\Models\User;
use App\Services\SlotGenerator;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/*
| "Use it the wrong way" sweep: every route, as every kind of visitor, with tampered
| links and garbage form input. Nothing may crash (HTTP 500). Wrong input must be
| answered with a normal page, a validation message, a 403/404 or a redirect.
*/

const ABUSE_FIELDS = [
    'access_notes', 'address_area', 'address_line', 'area', 'bio', 'body', 'business_name', 'categories', 'category',
    'commission_rate', 'contact_email', 'contact_name', 'contact_phone', 'coverage_areas', 'current_password', 'description',
    'email', 'hours', 'is_active', 'method', 'mode', 'name', 'note', 'offers_house_call', 'offers_studio', 'option',
    'owner_name', 'password', 'password_confirmation', 'payment_status', 'phone', 'price', 'q', 'rating', 'reason',
    'saved_address', 'status', 'tab', 'tagline', 'token', 'travel_fee', 'service', 'length', 'addons', 'date', 'time',
    'month', 'week', 'page', 'sort', 'max', 'amount', 'card_number', 'card_expiry', 'card_cvc', 'card_name', 'cashtag',
    'session_id', 'filter', 'view', 'from', 'to', 'year', 'show',
];

/** Garbage values, each sent in every field at once. */
function abuseValues(): array
{
    return [
        'array' => ['x', ['nested']],
        'empty' => '',
        'huge' => str_repeat('A', 70000),
        'script' => '<script>alert(1)</script>"><img src=x onerror=alert(1)>',
        'sql' => "' OR '1'='1' -- ;DROP TABLE users;",
        'nul' => "abc\0def",
        'emoji' => '💇🏾‍♀️👑🔥',
        'negative' => '-1',
        'big number' => '99999999999999999999999',
        'float' => '1e999',
        'bad date' => '2026-02-30',
        'zero date' => '0000-00-00',
        'past date' => '1999-01-01',
        'bad time' => '25:61',
        'nan' => 'NaN',
        'unicode rtl' => "\u{202E}gnp.exe",
        'invalid utf8' => "\xC3\x28",
    ];
}

beforeEach(function () {
    Storage::fake('uploads');
    $this->seed(DatabaseSeeder::class);
    $this->withoutMiddleware(ThrottleRequests::class);
    // Let real crashes surface as 500 responses rather than exceptions thrown into the test.
    $this->withExceptionHandling();

    $stylist = Stylist::first();
    $other = Stylist::where('id', '!=', $stylist->id)->first();
    $booking = Booking::first();

    $this->params = [
        'stylist' => $stylist->slug,
        'booking' => $booking->reference,
        'service' => Service::where('stylist_id', $other->id)->value('id'),
        'photo' => PortfolioPhoto::value('id') ?? 1,
        'application' => StylistApplication::value('id') ?? 1,
        'token' => 'not-a-real-token',
        'id' => 1,
        'hash' => 'nothash',
    ];

    $this->visitors = [
        'guest' => null,
        'customer' => User::where('role', 'customer')->first(),
        'stylist' => $stylist->user,
        'admin' => User::where('role', 'admin')->first(),
    ];

    $this->crashes = [];
    $this->hit = function (string $who, string $method, string $uri, array $data = []) {
        // Fresh session for each call so one bad request can't hide the next.
        $this->flushSession();
        app('auth')->forgetGuards();
        $user = $this->visitors[$who];
        $req = $user ? $this->actingAs($user) : $this;
        $res = $req->call($method, $uri, $data);
        if ($res->getStatusCode() >= 500) {
            $msg = $res->exception?->getMessage() ?? '';
            $this->crashes["$who $method $uri"] = mb_substr($msg, 0, 160);
        }
    };
});

function abuseRoutes(): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->reject(fn ($r) => str_starts_with($r->uri(), '_') || str_starts_with($r->uri(), 'livewire') || str_starts_with($r->uri(), 'storage') || $r->uri() === 'up')
        ->flatMap(fn ($r) => collect($r->methods())->reject(fn ($m) => $m === 'HEAD')->map(fn ($m) => [$m, $r]))
        ->all();
}

function abuseUri($route, array $params): string
{
    return '/'.ltrim(preg_replace_callback('/\{(\w+)(:\w+)?\??\}/', fn ($m) => $params[$m[1]] ?? 'x', $route->uri()), '/');
}

test('no page or form crashes on garbage input, for any visitor', function (string $who) {
    foreach (abuseRoutes() as [$method, $route]) {
        $uri = abuseUri($route, $this->params);
        foreach (abuseValues() as $value) {
            $data = array_fill_keys(ABUSE_FIELDS, $value);
            ($this->hit)($who, $method, $method === 'GET' ? $uri.'?'.http_build_query($data) : $uri, $method === 'GET' ? [] : $data);
        }
        ($this->hit)($who, $method, $uri); // and with nothing at all
    }

    if ($this->crashes) { // full list, since the failure message gets cut short
        file_put_contents(storage_path('logs/abuse-garbage-'.$who.'.json'), json_encode($this->crashes, JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE));
    }
    expect($this->crashes)->toBe([]);
})->with(['guest', 'customer', 'stylist', 'admin']); // one case per visitor, so they can run side by side

test('tampered route ids never crash', function () {
    $junk = ['0', '-1', '999999999', 'abc', "VBB-'--", '%00', str_repeat('9', 400), '..%2F..%2F.env'];

    foreach (abuseRoutes() as [$method, $route]) {
        if (! preg_match('/\{/', $route->uri())) {
            continue;
        }
        foreach ($junk as $j) {
            $uri = abuseUri($route, array_map(fn () => $j, $this->params));
            foreach (array_keys($this->visitors) as $who) {
                ($this->hit)($who, $method, $uri);
            }
        }
    }

    if ($this->crashes) { // full list, since the failure message gets cut short
        file_put_contents(storage_path('logs/abuse-ids.json'), json_encode($this->crashes, JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE));
    }
    expect($this->crashes)->toBe([]);
});

test('nobody can see or change a booking, service or photo that is not theirs', function () {
    $booking = Booking::whereNotNull('contact_phone')->first();
    $owner = $booking->customer;
    $ownStylist = $booking->stylist;

    $otherCustomer = User::where('role', 'customer')->where('id', '!=', $owner->id)->first();
    $otherStylist = Stylist::where('id', '!=', $ownStylist->id)->first()->user;
    $service = Service::where('stylist_id', $ownStylist->id)->first();
    $photo = PortfolioPhoto::where('stylist_id', $ownStylist->id)->first();

    $snapshot = fn () => collect(['bookings', 'services', 'portfolio_photos', 'payments', 'reviews', 'stylists', 'users'])
        ->mapWithKeys(fn ($t) => [$t => md5(json_encode(DB::table($t)->orderBy('id')->get()))])->all();
    $before = $snapshot();

    $ref = $booking->reference;
    $attempts = [
        ['GET', "/bookings/$ref"], ['POST', "/bookings/$ref/cancel"], ['GET', "/bookings/$ref/pay"],
        ['POST', "/bookings/$ref/pay", ['option' => 'full', 'method' => 'card']], ['POST', "/bookings/$ref/review", ['rating' => 1, 'body' => 'Terrible, never go here at all.']],
        ['GET', "/studio/bookings/$ref"], ['POST', "/studio/bookings/$ref/accept"], ['POST', "/studio/bookings/$ref/decline"],
        ['POST', "/studio/bookings/$ref/cancel"], ['POST', "/studio/bookings/$ref/complete"],
        ['GET', "/studio/services/{$service->id}/edit"], ['PUT', "/studio/services/{$service->id}", ['name' => 'Hacked', 'category' => $service->category, 'price' => 1, 'hours' => 1]],
        ['POST', "/studio/services/{$service->id}/toggle"], ['DELETE', "/studio/services/{$service->id}"],
        ['DELETE', '/studio/portfolio/'.($photo?->id ?? 0)],
        ['PATCH', "/admin/bookings/$ref", ['status' => 'cancelled']], ['POST', "/admin/payouts/{$ownStylist->id}"],
        ['POST', "/admin/providers/{$ownStylist->slug}/toggle"], ['PATCH', "/admin/providers/{$ownStylist->slug}", ['commission_rate' => 0]],
    ];

    foreach (['guest' => null, 'other customer' => $otherCustomer, 'other stylist' => $otherStylist, 'the customer, on studio/admin' => $owner] as $who => $user) {
        foreach ($attempts as $a) {
            [$method, $uri] = $a;
            if ($who === 'the customer, on studio/admin' && ! preg_match('#^/(studio|admin)#', $uri)) {
                continue; // the owner may of course use their own booking pages
            }
            $this->flushSession();
            app('auth')->forgetGuards();
            $res = ($user ? $this->actingAs($user) : $this)->call($method, $uri, $a[2] ?? []);

            expect($res->getStatusCode())->toBeIn($user ? [403, 404] : [302, 401, 403, 404], "$who $method $uri gave {$res->getStatusCode()}");
            if ($method === 'GET') {
                expect($res->getContent())->not->toContain($booking->contact_phone, "$who saw the phone number on $uri");
            }
        }
    }

    expect($snapshot())->toBe($before);
});

test('the live booking card, calendar, search and hours editor survive tampered values', function () {
    $stylist = Stylist::first();
    $otherService = Service::where('stylist_id', '!=', $stylist->id)->value('id');
    $junk = ['', 'x', '-1', '0', '99999999999', '2026-02-30', '0000-00-00', '25:61', '<script>alert(1)</script>', str_repeat('9', 5000), "\0"];
    $failures = [];
    $try = function (string $what, Closure $fn) use (&$failures) {
        try {
            $fn();
        } catch (ValidationException|\Symfony\Component\HttpKernel\Exception\HttpException) {
            // a refusal is the right answer
        } catch (Throwable $e) {
            $failures[$what] = get_class($e).': '.mb_substr($e->getMessage(), 0, 140);
        }
    };

    $this->actingAs(User::where('role', 'customer')->first());
    foreach ($junk as $j) {
        $try("card length $j", fn () => Livewire::test(BookingCard::class, ['stylist' => $stylist])->call('setLength', $j)->call('setMode', $j)->call('slotPicked', $j, $j)->call('continueToBooking'));
        $try("calendar $j", fn () => Livewire::test(AvailabilityCalendar::class, ['stylist' => $stylist])->call('pickDate', $j)->call('pickTime', $j)->call('quoteChanged', null, $j));
        $try("search $j", fn () => Livewire::test(FindStylists::class)->set('q', $j)->set('mode', $j)->set('area', $j)->set('sort', $j)->set('category', $j));
    }
    $try('card: another stylist\'s service', fn () => Livewire::test(BookingCard::class, ['stylist' => $stylist])->set('serviceId', $otherService)->call('toggleAddon', 999999)->call('continueToBooking'));
    $try('search: max as text', fn () => Livewire::test(FindStylists::class)->set('max', -5));

    $this->actingAs($stylist->user);
    foreach ($junk as $j) {
        $try("hours $j", fn () => Livewire::test(AvailabilityEditor::class)->set('start', $j)->set('end', $j));
        // A date that isn't real is refused with 422 (Livewire's test tool then can't read a snapshot).
        $try("block day $j", function () use ($j) {
            try {
                Livewire::test(AvailabilityEditor::class)->call('toggleBlocked', $j);
            } catch (InvalidArgumentException $e) {
                if (! str_contains($e->getMessage(), 'snapshot')) {
                    throw $e;
                }
            }
        });

    }

    $hours = $stylist->weeklyHours()->get(['weekday', 'start_time', 'end_time'])->toArray();
    try {
        Livewire::test(AvailabilityEditor::class)->call('toggleDay', 9);
    } catch (InvalidArgumentException) {
    }
    expect($stylist->weeklyHours()->get(['weekday', 'start_time', 'end_time'])->toArray())->toBe($hours);

    expect($failures)->toBe([]);
});

test('a booking can not be cancelled twice or after it is completed, and refunds are not doubled', function () {
    $customer = User::where('role', 'customer')->first();
    $booking = $customer->bookings()->upcoming()->first();
    expect($booking)->not->toBeNull();

    $this->actingAs($customer)->post("/bookings/{$booking->reference}/cancel");
    $paidOnce = $booking->fresh()->refundDue();
    $this->actingAs($customer)->post("/bookings/{$booking->reference}/cancel");

    expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled)
        ->and($booking->fresh()->refundDue())->toBe($paidOnce);

    $done = $customer->bookings()->where('status', BookingStatus::Completed)->first();
    if ($done) {
        $this->actingAs($customer)->post("/bookings/{$done->reference}/cancel");
        expect($done->fresh()->status)->toBe(BookingStatus::Completed);
    }
});

test('prices sent with the booking form are ignored: the server works them out', function () {
    $customer = User::where('role', 'customer')->first();
    $stylist = Stylist::whereHas('activeServices')->first();
    $service = $stylist->activeServices->first();
    $before = Booking::max('id');

    // Find a real open time from the server, then post with tampered money fields.
    $slots = app(SlotGenerator::class);
    $minutes = $service->duration_min + 180; // room for any hair length
    $date = $slots->nextAvailableDate($stylist, $minutes);
    $times = $date ? $slots->startTimes($stylist, $date, $minutes) : [];
    $quote = $times ? ['service' => $service->id, 'length' => 'shoulder', 'mode' => 'studio', 'date' => $date->toDateString(), 'time' => $times[0]] : null;
    expect($quote)->not->toBeNull();

    $this->actingAs($customer)->post(route('bookings.store', $stylist), $quote + [
        'contact_name' => 'Ama', 'contact_email' => 'ama@example.com', 'contact_phone' => '(301) 555-0102',
        'total' => 1, 'subtotal' => 1, 'booking_fee' => 0, 'price' => 1, 'amount_due_now' => 1, 'commission_amount' => 0,
    ]);

    $new = Booking::where('id', '>', $before)->first();
    expect($new)->not->toBeNull()
        ->and($new->subtotal)->toBeGreaterThanOrEqual($service->price)
        ->and($new->total)->toBeGreaterThan(1);
});
