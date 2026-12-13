<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: tests/Feature/SecurityLogTest.php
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

use App\Models\Service;
use App\Models\Stylist;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Monolog\Formatter\JsonFormatter;

/*
| The security log: one JSON line per event with action, outcome, UTC time,
| user, role and IP. Passwords never appear in it.
*/

beforeEach(function () {
    $this->logFile = tempnam(sys_get_temp_dir(), 'sec');
    config(['logging.channels.security' => ['driver' => 'single', 'path' => $this->logFile, 'level' => 'info', 'formatter' => JsonFormatter::class]]);
    Log::forgetChannel('security');

    $this->events = function (): array {
        return collect(file($this->logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES))
            ->map(fn ($line) => json_decode($line, true))->all();
    };
    $this->event = fn (string $action) => collect(($this->events)())->firstWhere('message', $action);
});

test('successful and failed logins are recorded, never the password', function () {
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'not-the-password-xyz']);
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);

    $failed = collect(($this->events)())->first(fn ($e) => $e['message'] === 'login' && $e['context']['outcome'] === 'failure');
    $ok = collect(($this->events)())->first(fn ($e) => $e['message'] === 'login' && $e['context']['outcome'] === 'success');

    expect($failed['context'])->toMatchArray(['email' => $user->email, 'known_account' => true])
        ->toHaveKeys(['at_utc', 'ip'])
        ->and($failed['context']['at_utc'])->toEndWith('Z')
        ->and($ok['context']['user_id'])->toBe($user->id)
        ->and(file_get_contents($this->logFile))->not->toContain('not-the-password-xyz');
});

test('lockouts are recorded', function () {
    $user = User::factory()->create();
    foreach (range(1, 6) as $i) {
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-'.$i]);
    }

    expect(($this->event)('login_locked_out'))->not->toBeNull();
});

test('password changes and reset requests are recorded', function () {
    $user = User::factory()->customer()->create();

    $this->actingAs($user)->from('/account')->put('/password', ['current_password' => 'password', 'password' => 'New-Passw0rd!', 'password_confirmation' => 'New-Passw0rd!']);
    $this->post('/logout');
    $this->post('/forgot-password', ['email' => 'nobody@example.com']);

    expect(($this->event)('password_changed')['context']['user_id'])->toBe($user->id)
        ->and(($this->event)('password_reset_requested')['context'])->toMatchArray(['outcome' => 'failure', 'email' => 'nobody@example.com'])
        ->and(file_get_contents($this->logFile))->not->toContain('New-Passw0rd!');
});

test('admin changes are recorded with who, what and the outcome', function () {
    $admin = User::factory()->admin()->create();
    $stylist = Stylist::factory()->create();

    $this->actingAs($admin)->patch(route('admin.providers.update', $stylist), ['commission_rate' => 20]);

    $e = ($this->event)('admin.providers.update');
    expect($e['context'])->toMatchArray(['user_id' => $admin->id, 'role' => 'admin', 'method' => 'PATCH'])
        ->and($e['context']['target'])->toBe(['Stylist:'.$stylist->getRouteKey()])
        ->and($e['context']['fields'])->toContain('commission_rate');
});

test('stylist price changes are recorded', function () {
    $stylist = Stylist::factory()->create();
    $service = Service::factory()->for($stylist)->create();

    $this->actingAs($stylist->user)->put(route('studio.services.update', $service), [
        'name' => $service->name, 'category' => $service->category, 'price' => 199, 'hours' => 3, 'is_active' => '1',
    ]);

    expect(($this->event)('studio.services.update')['context'])->toMatchArray(['user_id' => $stylist->user_id, 'role' => 'stylist'])
        ->and(($this->event)('studio.services.update')['context']['fields'])->toContain('price');
});

test('refused requests are recorded', function () {
    $customer = User::factory()->customer()->create();
    $this->actingAs($customer)->get('/admin')->assertForbidden();

    expect(($this->event)('access_denied')['context'])->toMatchArray(['user_id' => $customer->id, 'path' => '/admin', 'outcome' => 'failure']);
});

test('each entry is a single JSON line even when input contains newlines', function () {
    \App\Support\SecurityLog::record('login', 'failure', ['email' => "evil@example.com\n{\"message\":\"login\",\"forged\":true}"]);

    $lines = file($this->logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    expect($lines)->toHaveCount(1)
        ->and(json_decode($lines[0], true)['context']['email'])->toContain("\n{\"message\"");
});
