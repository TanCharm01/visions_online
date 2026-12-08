<?php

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
