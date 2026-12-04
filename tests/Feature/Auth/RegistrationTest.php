<?php

use App\Enums\Role;
use App\Models\User;

test('registration screen can be rendered', function () {
    $this->get('/register')->assertOk()->assertSee('Create your account');
});

test('new users can register and become customers', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'phone' => '024 000 0000',
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('account'));

    $user = User::where('email', 'test@example.com')->first();
    expect($user->role)->toBe(Role::Customer)
        ->and($user->phone)->toBe('024 000 0000');
});

test('registration requires a valid phone number', function () {
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'phone' => '12',
        'password' => 'password',
    ])->assertSessionHasErrors('phone');

    $this->assertGuest();
});

test('a user cannot make themselves an admin or stylist when registering', function () {
    $this->post('/register', [
        'name' => 'Sneaky',
        'email' => 'sneaky@example.com',
        'phone' => '024 000 0000',
        'password' => 'password',
        'role' => 'admin',
    ]);

    expect(User::where('email', 'sneaky@example.com')->first()->role)->toBe(Role::Customer);
});
