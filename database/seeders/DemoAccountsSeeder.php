<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo logins for each role (see README). Password for all: "password".
 * Stylist pages are seeded by StylistsSeeder; bookings arrive in a later slice.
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

    /** Customers who wrote the seeded reviews (names from the prototype's bookings and Accra). */
    public const REVIEWERS = [
        'selina@visions.test' => ['Selina Tetteh', '020 118 7733'],
        'mavis@visions.test' => ['Mavis Appiah', '055 902 4417'],
        'akosua@visions.test' => ['Akosua Darko', '024 661 2083'],
        'adwoa@visions.test' => ['Adwoa Nyarko', '027 504 1196'],
        'dzifa@visions.test' => ['Dzifa Agbeko', '050 233 7480'],
        'nanaama@visions.test' => ['Nana Ama Ofori', '054 318 9062'],
        'efua@visions.test' => ['Efua Bonsu', '020 745 3319'],
    ];

    public function run(): void
    {
        $password = Hash::make(self::PASSWORD);

        $this->account('admin@visions.test', 'Visions Admin', '024 000 0001', Role::Admin, $password);

        // Prototype's demo customer.
        $this->account('ama@visions.test', 'Ama Mensah', '024 123 4567', Role::Customer, $password);

        foreach (self::REVIEWERS as $email => [$name, $phone]) {
            $this->account($email, $name, $phone, Role::Customer, $password);
        }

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
