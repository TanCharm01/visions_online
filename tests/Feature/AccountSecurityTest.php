<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: tests/Feature/AccountSecurityTest.php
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

use App\Auth\UserSessions;
use App\Http\Middleware\AdminIdleTimeout;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Models\User;
use App\Notifications\AccountSecurityNotice;
use App\Providers\AppServiceProvider;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

/*
| Account protections from the security checklist: no account enumeration on
| "forgot password", re-authentication for sensitive changes, signing other
| devices out, security emails, and reset links built from APP_URL.
*/

function fakeSession(User $user, string $id): void
{
    DB::table('sessions')->insert(['id' => $id, 'user_id' => $user->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => '', 'last_activity' => time()]);
}

test('forgot password gives the same answer for known and unknown emails', function () {
    Notification::fake();
    $user = User::factory()->create();

    $known = $this->post('/forgot-password', ['email' => $user->email]);
    $unknown = $this->post('/forgot-password', ['email' => 'nobody@example.com']);

    $known->assertSessionHas('status', PasswordResetLinkController::SENT)->assertSessionHasNoErrors();
    $unknown->assertSessionHas('status', PasswordResetLinkController::SENT)->assertSessionHasNoErrors();
    Notification::assertSentTo($user, ResetPassword::class);
});

test('asking twice in a row still gives the same answer', function () {
    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);
    $this->post('/forgot-password', ['email' => $user->email])
        ->assertSessionHas('status', PasswordResetLinkController::SENT)->assertSessionHasNoErrors();
});

test('forgot password is rate limited', function () {
    foreach (range(1, 5) as $i) {
        $this->post('/forgot-password', ['email' => "a{$i}@example.com"])->assertStatus(302);
    }
    $this->post('/forgot-password', ['email' => 'a6@example.com'])->assertStatus(429);
});

test('changing email or saved address needs the current password', function (array $change) {
    $user = User::factory()->customer()->create(['saved_address' => '1 Old Road']);
    $base = ['name' => $user->name, 'email' => $user->email, 'phone' => '(301) 555-0102', 'saved_address' => '1 Old Road'];

    $this->actingAs($user)->patch('/account/profile', [...$base, ...$change])->assertSessionHasErrors('current_password');
    $this->actingAs($user)->patch('/account/profile', [...$base, ...$change, 'current_password' => 'wrong-one'])->assertSessionHasErrors('current_password');
    $this->actingAs($user)->patch('/account/profile', [...$base, ...$change, 'current_password' => 'password'])->assertSessionHasNoErrors();

    expect($user->refresh()->only(array_keys($change)))->toBe($change);
})->with([
    'email' => [['email' => 'new@example.com']],
    'saved address' => [['saved_address' => '2 New Road']],
]);

test('name and phone can change without the password', function () {
    $user = User::factory()->customer()->create();

    $this->actingAs($user)->patch('/account/profile', ['name' => 'New Name', 'email' => $user->email, 'phone' => '(301) 555-0199', 'saved_address' => $user->saved_address])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->name)->toBe('New Name');
});

test('the old address is told when the email changes', function () {
    Notification::fake();
    $user = User::factory()->customer()->create(['email' => 'old@example.com']);

    $this->actingAs($user)->patch('/account/profile', ['name' => $user->name, 'email' => 'new@example.com', 'phone' => '(301) 555-0102', 'saved_address' => $user->saved_address, 'current_password' => 'password']);

    Notification::assertSentTo(new AnonymousNotifiable, AccountSecurityNotice::class, fn ($n, $channels, $notifiable) => $n->event === AccountSecurityNotice::EMAIL_CHANGED
        && $notifiable->routes['mail'] === 'old@example.com' && $n->newEmail === 'new@example.com');
});

test('changing the password signs out other devices and sends a notice', function () {
    Notification::fake();
    config(['session.driver' => 'database']);
    $user = User::factory()->customer()->create();
    fakeSession($user, 'phone-session');
    fakeSession($user, 'laptop-session');
    $other = User::factory()->create();
    fakeSession($other, 'someone-else');

    $this->actingAs($user)->from('/account?tab=profile')->put('/password', [
        'current_password' => 'password', 'password' => 'New-Passw0rd!', 'password_confirmation' => 'New-Passw0rd!',
    ])->assertSessionHasNoErrors();

    // The phone and laptop are signed out; only this browser's new session may remain.
    expect(DB::table('sessions')->whereIn('id', ['phone-session', 'laptop-session'])->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('user_id', $user->id)->count())->toBeLessThanOrEqual(1)
        ->and(DB::table('sessions')->where('id', 'someone-else')->exists())->toBeTrue();
    Notification::assertSentTo($user, AccountSecurityNotice::class, fn ($n) => $n->event === AccountSecurityNotice::PASSWORD_CHANGED);
});

test('a password reset signs out every device and sends a notice', function () {
    Notification::fake();
    config(['session.driver' => 'database']);
    $user = User::factory()->create();
    fakeSession($user, 'stolen-session');

    $this->post('/forgot-password', ['email' => $user->email]);
    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $this->post('/reset-password', ['token' => $notification->token, 'email' => $user->email, 'password' => 'Braids&Twists2026', 'password_confirmation' => 'Braids&Twists2026'])
            ->assertSessionHasNoErrors();

        return true;
    });

    expect(DB::table('sessions')->where('user_id', $user->id)->exists())->toBeFalse();
    Notification::assertSentTo($user, AccountSecurityNotice::class, fn ($n) => $n->event === AccountSecurityNotice::PASSWORD_RESET);
});

test('session helper ends only the right sessions', function () {
    config(['session.driver' => 'database']);
    $user = User::factory()->create();
    fakeSession($user, 'a');
    fakeSession($user, 'b');
    fakeSession($user, 'c');
    $sessions = app(UserSessions::class);

    expect($sessions->countOthers($user, 'a'))->toBe(2)
        ->and($sessions->endOthers($user, 'a'))->toBe(2)
        ->and(DB::table('sessions')->pluck('id')->all())->toBe(['a'])
        ->and($sessions->endAll($user))->toBe(1);
});

test('live, links are built from APP_URL and not from the Host header', function () {
    config(['app.url' => 'https://visions.example']);
    app()->detectEnvironment(fn () => 'production');
    (new AppServiceProvider(app()))->boot();

    $this->get('/', ['Host' => 'evil.example']);
    expect(url('/reset-password/abc'))->toBe('https://visions.example/reset-password/abc');

    URL::forceRootUrl(null);
});

test('admins are signed out after 30 idle minutes', function () {
    $admin = User::factory()->admin()->create();
    $idle = fn (int $minutes) => [AdminIdleTimeout::KEY => now()->subMinutes($minutes)->timestamp];

    $this->actingAs($admin)->withSession($idle(29))->get('/admin')->assertOk();

    $this->actingAs($admin)->withSession($idle(31))->get('/admin')
        ->assertRedirect(route('login'))->assertSessionHas('status');
    $this->assertGuest();
});

test('every admin page records activity', function () {
    $this->actingAs(User::factory()->admin()->create())->get('/admin')
        ->assertSessionHas(AdminIdleTimeout::KEY, fn ($t) => abs($t - time()) < 5);
});

test('customers and stylists are not affected by the admin timeout', function () {
    $user = User::factory()->customer()->create();

    $this->actingAs($user)->get('/account')->assertOk();
    $this->travel(45)->minutes();
    $this->get('/account')->assertOk();
});

test('sign out other devices ends every other session', function (string $role) {
    config(['session.driver' => 'database']);
    $user = $role === 'stylist' ? \App\Models\Stylist::factory()->create()->user : User::factory()->{$role}()->create();
    fakeSession($user, 'old-phone');
    fakeSession($user, 'old-laptop');

    $page = ['customer' => '/account', 'stylist' => '/studio', 'admin' => '/admin'][$role];
    $this->actingAs($user)->get($page)->assertSee('Sign out other devices');
    $this->from($page)->post('/sessions/others')->assertRedirect($page)
        ->assertSessionHas('status', fn ($m) => str_starts_with($m, 'Signed out of '));

    expect(DB::table('sessions')->whereIn('id', ['old-phone', 'old-laptop'])->exists())->toBeFalse();
})->with(['customer', 'stylist', 'admin']);

test('signed-in pages are not cached, public pages may be', function () {
    $this->get('/')->assertHeaderMissing('X-Robots-Tag');
    expect($this->get('/')->headers->get('Cache-Control'))->not->toContain('no-store');

    $this->actingAs(User::factory()->customer()->create())->get('/account')
        ->assertHeader('Cache-Control', 'no-store, private');
});

test('private areas ask search engines not to index them', function (string $url) {
    $this->get($url)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
})->with(['/admin', '/studio', '/account', '/login']);
