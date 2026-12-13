<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: tests/Feature/SiteIntegrityTest.php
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
use App\Models\Booking;
use App\Models\Service;
use App\Models\Stylist;
use App\Models\StylistApplication;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/*
| Whole-site checks: every link a visitor can see goes somewhere real, and the
| limits the browser enforces are enforced again by the server when bypassed.
*/

beforeEach(function () {
    Storage::fake('uploads');
    $this->seed(DatabaseSeeder::class);
    $this->withoutMiddleware(ThrottleRequests::class);
});

/** Same-site links on a page (no mailto:, no external sites, no #anchors). */
function siteLinks(string $html): array
{
    preg_match_all('/<a\b[^>]*\bhref="([^"]+)"/i', $html, $m);
    $host = parse_url(config('app.url'), PHP_URL_HOST);

    return collect($m[1])
        ->map(fn ($h) => html_entity_decode($h))
        ->filter(fn ($h) => str_starts_with($h, '/') || parse_url($h, PHP_URL_HOST) === $host)
        ->map(function ($h) {
            $path = parse_url($h, PHP_URL_PATH) ?: '/';
            $query = parse_url($h, PHP_URL_QUERY);

            return $path.($query ? '?'.$query : '');
        })
        ->unique()->values()->all();
}

test('every link each kind of visitor can see leads to a working page', function (?string $role) {
    $user = match ($role) {
        null => null,
        'stylist' => Stylist::first()->user,
        default => User::where('role', $role)->first(),
    };

    $queue = ['/', '/stylists', '/become-a-stylist', '/privacy', '/terms', '/login', '/register'];
    if ($user) {
        $queue[] = $user->homeUrl();
    }
    $seen = [];
    $broken = [];

    while ($queue && count($seen) < 400) {
        $url = array_shift($queue);
        if (isset($seen[$url])) {
            continue;
        }
        $seen[$url] = true;

        $this->flushSession();
        app('auth')->forgetGuards();
        $res = ($user ? $this->actingAs($user) : $this)->get($url);
        $status = $res->getStatusCode();

        if ($status >= 400) {
            $broken[$url] = $status;
            continue;
        }
        if ($status === 200 && str_contains((string) $res->headers->get('Content-Type'), 'html')) {
            foreach (siteLinks($res->getContent()) as $link) {
                // Stay on pages, not files; one sample per stylist/booking family is plenty.
                if (! isset($seen[$link]) && ! preg_match('#^/(build|storage|uploads)/#', $link)) {
                    $queue[] = $link;
                }
            }
        }
    }

    expect($broken)->toBe([])
        ->and(count($seen))->toBeGreaterThan(10);
})->with([
    'guest' => [null],
    'customer' => ['customer'],
    'stylist' => ['stylist'],
    'admin' => ['admin'],
]);

test('limits the browser enforces are enforced again when the browser is bypassed', function () {
    $customer = User::where('role', 'customer')->first();
    $stylist = Stylist::first();
    $admin = User::where('role', 'admin')->first();
    $long = fn (int $n) => str_repeat('a', $n);
    $booking = Booking::where('stylist_id', $stylist->id)->whereIn('status', [BookingStatus::Completed])->first();

    $checks = [
        // [who, method, url, data, field that must be refused]
        [null, 'POST', '/register', ['name' => '', 'email' => 'not-an-email', 'phone' => '', 'password' => 'x', 'password_confirmation' => 'y'], 'email'],
        [null, 'POST', '/login', ['email' => '', 'password' => ''], 'email'],
        [null, 'POST', '/forgot-password', ['email' => 'nope'], 'email'],
        [$customer, 'POST', '/become-a-stylist', ['business_name' => $long(200), 'owner_name' => '', 'email' => 'bad', 'phone' => 'x', 'bio' => $long(2000)], 'business_name'],
        [$customer, 'PATCH', '/account/profile', ['name' => '', 'email' => 'bad', 'phone' => '123'], 'email'],
        [$stylist->user, 'PUT', '/studio/profile', ['business_name' => $long(200), 'area' => 'Atlantis', 'tagline' => $long(300), 'bio' => $long(3000)], 'business_name'],
        [$stylist->user, 'POST', '/studio/services', ['name' => $long(200), 'category' => 'Nope', 'price' => -5, 'hours' => 99, 'description' => $long(500)], 'name'],
        [$admin, 'POST', route('admin.payouts.store', $stylist), ['note' => $long(400)], 'note'],
    ];
    if ($booking?->customer) {
        $checks[] = [$booking->customer, 'POST', "/bookings/{$booking->reference}/review", ['rating' => 9, 'body' => $long(1500)], 'rating'];
    }
    $app = StylistApplication::where('status', 'pending')->first();
    if ($app) {
        $checks[] = [$admin, 'POST', "/admin/applications/{$app->id}/reject", ['note' => $long(400)], 'note'];
    }

    $counts = fn () => [User::count(), Service::count(), StylistApplication::count(), \App\Models\Payout::count(), \App\Models\Review::count()];
    $before = $counts();

    foreach ($checks as [$who, $method, $url, $data, $field]) {
        $this->flushSession();
        app('auth')->forgetGuards();
        $res = ($who ? $this->actingAs($who) : $this)->from('/')->call($method, $url, $data);
        try {
            $res->assertSessionHasErrors($field);
        } catch (\PHPUnit\Framework\AssertionFailedError $e) {
            $this->fail("$method $url (status {$res->getStatusCode()}, to {$res->headers->get('Location')}) did not refuse a bad '$field'");
        }
    }

    expect($counts())->toBe($before);
});

test('stylists and admins can change their own password from their dashboard', function (string $who) {
    $user = $who === 'stylist' ? Stylist::first()->user : User::where('role', 'admin')->first();
    $page = $who === 'stylist' ? '/studio/security' : '/admin/security';

    $this->actingAs($user)->get($page)->assertOk()->assertSee('Change password')->assertSee('Sign out other devices');
    $this->actingAs($user)->get($user->homeUrl())->assertSee($page, false);

    $this->actingAs($user)->from($page)->put('/password', [
        'current_password' => 'password', 'password' => 'New-Passw0rd!', 'password_confirmation' => 'New-Passw0rd!',
    ])->assertRedirect($page)->assertSessionHas('status');

    expect(Hash::check('New-Passw0rd!', $user->fresh()->password))->toBeTrue();
})->with(['stylist', 'admin']);

test('customers are not shown the dashboard security page', function () {
    $this->actingAs(User::where('role', 'customer')->first())->get('/studio/security')->assertForbidden();
});

test('logging out says so', function () {
    $this->actingAs(User::first())->post('/logout')->assertRedirect('/')->assertSessionHas('status', 'You are logged out. See you soon.');
});

test('script typed into names, bios and reviews is shown as text, never run', function () {
    $evil = '<script>alert("x")</script><img src=x onerror=alert(1)>';
    $stylist = Stylist::first();
    $stylist->forceFill(['business_name' => 'Glow '.$evil, 'bio' => 'Bio '.$evil, 'tagline' => $evil])->save();
    $customer = User::where('role', 'customer')->first();
    $customer->forceFill(['name' => 'Ama '.$evil])->save();
    $booking = Booking::where('stylist_id', $stylist->id)->whereNotNull('contact_name')->first();
    $booking?->forceFill(['contact_name' => 'Ama '.$evil, 'access_notes' => $evil])->save();
    \App\Models\Review::query()->where('stylist_id', $stylist->id)->update(['body' => 'Lovely '.$evil]);

    $pages = [
        [null, '/stylists'], [null, '/stylists/'.$stylist->slug], [null, '/'],
        [$customer, '/account'], [$stylist->user, '/studio'], [$stylist->user, '/studio/bookings?tab=all'],
        [User::where('role', 'admin')->first(), '/admin/bookings'], [User::where('role', 'admin')->first(), '/admin/providers'],
    ];
    if ($booking) {
        $pages[] = [$stylist->user, '/studio/bookings/'.$booking->reference];
    }

    foreach ($pages as [$who, $url]) {
        $this->flushSession();
        app('auth')->forgetGuards();
        $html = ($who ? $this->actingAs($who) : $this)->get($url)->assertOk()->getContent();
        expect($html)->not->toContain('<script>alert("x")</script>', $url)
            ->not->toContain('<img src=x onerror', $url);
    }
});

test('a client can cancel from the booking page; both sides are emailed and the policy is linked', function () {
    \Illuminate\Support\Facades\Notification::fake();
    $booking = Booking::query()->upcoming()->where('payment_status', '!=', 'unpaid')->first();
    expect($booking)->not->toBeNull();
    $customer = $booking->customer;

    $this->actingAs($customer)->get('/bookings/'.$booking->reference)
        ->assertSee('Cancel this appointment')->assertSee(route('terms').'#cancelling', false);
    $this->actingAs($customer)->get('/terms')->assertSee('id="cancelling"', false)->assertSee('no cancellation fee');

    $this->actingAs($customer)->post('/bookings/'.$booking->reference.'/cancel')
        ->assertRedirect(route('account', ['tab' => 'upcoming']))->assertSessionHas('status');

    expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled)
        ->and($booking->fresh()->refundDue())->toBe($booking->amount_paid);
    \Illuminate\Support\Facades\Notification::assertSentTo($booking->stylist->user, \App\Notifications\ClientCancelled::class);
    \Illuminate\Support\Facades\Notification::assertSentOnDemand(\App\Notifications\ClientCancelled::class);

    // Gone from the page once it can no longer be cancelled.
    $this->actingAs($customer)->get('/bookings/'.$booking->reference)->assertDontSee('Cancel this appointment');
});
