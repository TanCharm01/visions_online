<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('password can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/account?tab=profile')
        ->put('/password', [
            'current_password' => 'password',
            'password' => 'New-Passw0rd!',
            'password_confirmation' => 'New-Passw0rd!',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/account?tab=profile');

    $this->assertTrue(Hash::check('New-Passw0rd!', $user->refresh()->password));
});

test('correct password must be provided to update password', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/account?tab=profile')
        ->put('/password', [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response
        ->assertSessionHasErrorsIn('updatePassword', 'current_password')
        ->assertRedirect('/account?tab=profile');
});
