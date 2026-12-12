<?php

use App\Enums\Role;
use App\Models\User;

test('registration screen can be rendered with a confirm field and show-password buttons', function () {
    $this->get('/register')->assertOk()
        ->assertSee('Create your account')
        ->assertSee('name="password_confirmation"', false)
        ->assertSee('class="pw-t"', false);
});

test('signing up creates a customer and sends them to log in, without logging them in', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'phone' => '024 000 0000',
        'password' => 'Braids&Twists2026',
        'password_confirmation' => 'Braids&Twists2026',
    ]);

    $this->assertGuest();
    $response->assertRedirect(route('login'))->assertSessionHas('registered');

    $user = User::where('email', 'test@example.com')->first();
    expect($user->role)->toBe(Role::Customer)
        ->and($user->phone)->toBe('024 000 0000');

    // The login page confirms it and has the email filled in.
    $this->get(route('login'))->assertSee('Your account is ready')->assertSee('value="test@example.com"', false);

    // Then they log in like everyone else.
    $this->post('/login', ['email' => 'test@example.com', 'password' => 'Braids&Twists2026']);
    $this->assertAuthenticatedAs($user);
});

test('the passwords must match', function () {
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'phone' => '024 000 0000',
        'password' => 'password',
        'password_confirmation' => 'passw0rd',
    ])->assertSessionHasErrors(['password' => 'The two passwords do not match.']);

    expect(User::where('email', 'test@example.com')->exists())->toBeFalse();
});

test('registration requires a valid phone number', function () {
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'phone' => '12',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('phone');

    $this->assertGuest();
});

test('a user cannot make themselves an admin or stylist when registering', function () {
    $this->post('/register', [
        'name' => 'Sneaky',
        'email' => 'sneaky@example.com',
        'phone' => '024 000 0000',
        'password' => 'Braids&Twists2026',
        'password_confirmation' => 'Braids&Twists2026',
        'role' => 'admin',
    ]);

    expect(User::where('email', 'sneaky@example.com')->first()->role)->toBe(Role::Customer);
});

test('every password field has a show-password button', function () {
    $this->get('/login')->assertSee('class="pw-t"', false);
    $this->get('/reset-password/some-token?email=a@b.c')->assertSee('class="pw-t"', false);
});

test('weak passwords are refused at sign-up', function (string $weak) {
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'weak@example.com',
        'phone' => '024 000 0000',
        'password' => $weak,
        'password_confirmation' => $weak,
    ])->assertSessionHasErrors('password');

    $this->assertDatabaseMissing('users', ['email' => 'weak@example.com']);
})->with([
    'too short' => 'Ab1!xyz',
    'no uppercase' => 'braids&twists2026',
    'no number' => 'Braids&Twists',
    'no symbol' => 'BraidsTwists2026',
    'the old demo password' => 'password',
]);

test('the sign-up form explains the rules', function () {
    $this->get('/register')->assertSee('At least 10 characters, with an uppercase and a lowercase letter, a number and a symbol', false);
});
