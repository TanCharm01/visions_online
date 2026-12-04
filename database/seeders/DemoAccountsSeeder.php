<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo logins for each role (see README). Password for all: "password".
 * Stylist profiles, services and bookings for these users are seeded in later slices.
 */
class DemoAccountsSeeder extends Seeder
{
    public const PASSWORD = 'password';

    /** Stylist owners from the prototype, in its order. */
    public const STYLISTS = [
        'naa' => ['Naa Adjeley', '024 310 2201'],
        'esi' => ['Esi Quaye', '055 210 9981'],
        'kukua' => ['Kukua Danso', '027 339 0185'],
        'yaa' => ['Yaa Boateng', '024 880 3341'],
        'abena' => ['Abena Owusu', '050 417 6620'],
        'efia' => ['Efia Asante', '054 772 8814'],
    ];

    public function run(): void
    {
        $password = Hash::make(self::PASSWORD);

        $this->account('admin@visions.test', 'Visions Admin', '024 000 0001', Role::Admin, $password);

        // Prototype's demo customer.
        $this->account('ama@visions.test', 'Ama Mensah', '024 123 4567', Role::Customer, $password);

        foreach (self::STYLISTS as $handle => [$name, $phone]) {
            $this->account("{$handle}@visions.test", $name, $phone, Role::Stylist, $password);
        }
    }

    private function account(string $email, string $name, string $phone, Role $role, string $hash): User
    {
        $user = User::firstOrNew(['email' => $email]);
        $user->forceFill([
            'name' => $name,
            'phone' => $phone,
            'role' => $role,
            'password' => $hash,
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }
}
