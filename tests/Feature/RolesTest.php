<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: tests/Feature/RolesTest.php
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

use App\Models\Stylist;
use App\Models\User;

/*
| Each role has its own area. Guests are sent to login; signed-in users
| with the wrong role get a 403.
*/

dataset('areas', [
    'customer account' => ['/account', 'customer'],
    'stylist dashboard' => ['/studio', 'stylist'],
    'admin dashboard' => ['/admin', 'admin'],
]);

test('guests are redirected to login', function (string $url) {
    $this->get($url)->assertRedirect('/login');
})->with('areas');

test('each role can open its own area', function (string $url, string $role) {
    // A stylist account always comes with its stylist profile.
    $user = $role === 'stylist' ? Stylist::factory()->create()->user : User::factory()->{$role}()->create();

    $this->actingAs($user)->get($url)->assertOk();
})->with('areas');

test('other roles are forbidden', function (string $url, string $role) {
    foreach (['customer', 'stylist', 'admin'] as $other) {
        if ($other === $role) {
            continue;
        }

        $this->actingAs(User::factory()->{$other}()->create())->get($url)->assertForbidden();
    }
})->with('areas');

test('login sends each role to its own home', function (string $url, string $role) {
    $user = User::factory()->{$role}()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(url($url));
})->with('areas');

test('signed-in users visiting login are sent to their own home', function () {
    $stylist = User::factory()->stylist()->create();

    $this->actingAs($stylist)->get('/login')->assertRedirect(route('studio.overview'));
});

test('customers can update their profile', function () {
    $user = User::factory()->customer()->create();

    $this->actingAs($user)->patch('/account/profile', [
        'name' => 'Ama Mensah',
        'email' => $user->email,
        'phone' => '(301) 555-0102',
        'saved_address' => '4810 Palmer Road, Oxon Hill',
        'current_password' => 'password', // the address changes, so the password is needed
    ])->assertRedirect(route('account', ['tab' => 'profile']))->assertSessionHasNoErrors();

    expect($user->refresh())
        ->name->toBe('Ama Mensah')
        ->saved_address->toBe('4810 Palmer Road, Oxon Hill');
});

test('profile email must be unique', function () {
    $taken = User::factory()->create();
    $user = User::factory()->customer()->create();

    $this->actingAs($user)->patch('/account/profile', [
        'name' => $user->name,
        'email' => $taken->email,
        'phone' => '(301) 555-0102',
    ])->assertSessionHasErrors('email');
});

test('profile updates cannot change the role', function () {
    $user = User::factory()->customer()->create();

    $this->actingAs($user)->patch('/account/profile', [
        'name' => $user->name,
        'email' => $user->email,
        'phone' => '(301) 555-0102',
        'role' => 'admin',
    ]);

    expect($user->refresh()->isCustomer())->toBeTrue();
});
