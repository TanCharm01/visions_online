<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: tests/Feature/DemoAccountsSeederTest.php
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

use App\Models\User;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Support\Facades\Hash;

it('uses "password" for demo accounts locally', function () {
    $this->seed(DemoAccountsSeeder::class);

    expect(Hash::check('password', User::where('email', 'admin@visions.test')->value('password')))->toBeTrue();
});

it('uses the configured passwords when they are set', function () {
    config(['visions.demo.password' => 'demo-secret-1', 'visions.demo.admin_password' => 'admin-secret-2']);

    $this->seed(DemoAccountsSeeder::class);

    expect(Hash::check('admin-secret-2', User::where('email', 'admin@visions.test')->value('password')))->toBeTrue()
        ->and(Hash::check('demo-secret-1', User::where('email', 'ama@visions.test')->value('password')))->toBeTrue()
        ->and(Hash::check('password', User::where('email', 'admin@visions.test')->value('password')))->toBeFalse();
});

it('refuses to seed a live site without passwords', function () {
    app()->detectEnvironment(fn () => 'production');

    (new DemoAccountsSeeder)->run();
})->throws(RuntimeException::class, 'DEMO_PASSWORD');
