<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: database/seeders/DemoAccountsSeeder.php
 * AI Contribution: 55% AI-Assisted | 45% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the seeder code that inserts the records.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the seed data: stylists, services, prices, hours, reviews
 *     and demo accounts based on the real client, and the demo passwords taken from .env. I
 *     also reviewed, tested and debugged this file by hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo logins for each role (see README). Locally the password for all is
 * "password". In production DEMO_PASSWORD and ADMIN_PASSWORD must be set.
 * Stylist pages are seeded by StylistsSeeder; bookings arrive in a later slice.
 */
class DemoAccountsSeeder extends Seeder
{
    public const PASSWORD = 'password';

    /** Stylist owners from the prototype, in its order. */
    public const STYLISTS = [
        'naa' => ['Naa Adjeley', '(301) 555-0111'],
        'esi' => ['Esi Quaye', '(301) 555-0112'],
        'kukua' => ['Kukua Danso', '(240) 555-0113'],
        'yaa' => ['Yaa Boateng', '(301) 555-0114'],
        'abena' => ['Abena Owusu', '(202) 555-0115'],
        'efia' => ['Efia Asante', '(703) 555-0116'],
    ];

    /** Customers who wrote the seeded reviews (names from the prototype's bookings). */
    public const REVIEWERS = [
        'selina@visions.test' => ['Selina Tetteh', '(301) 555-0121'],
        'mavis@visions.test' => ['Mavis Appiah', '(240) 555-0122'],
        'akosua@visions.test' => ['Akosua Darko', '(301) 555-0123'],
        'adwoa@visions.test' => ['Adwoa Nyarko', '(202) 555-0124'],
        'dzifa@visions.test' => ['Dzifa Agbeko', '(301) 555-0125'],
        'nanaama@visions.test' => ['Nana Ama Ofori', '(240) 555-0126'],
        'efua@visions.test' => ['Efua Bonsu', '(703) 555-0127'],
    ];

    public function run(): void
    {
        $password = Hash::make($this->password('password'));
        $adminPassword = Hash::make($this->password('admin_password'));

        $this->account('admin@visions.test', 'Visions Admin', '(301) 555-0101', Role::Admin, $adminPassword);

        // Prototype's demo customer.
        $this->account('ama@visions.test', 'Ama Mensah', '(301) 555-0102', Role::Customer, $password);

        foreach (self::REVIEWERS as $email => [$name, $phone]) {
            $this->account($email, $name, $phone, Role::Customer, $password);
        }

        foreach (self::STYLISTS as $handle => [$name, $phone]) {
            $this->account("{$handle}@visions.test", $name, $phone, Role::Stylist, $password);
        }
    }

    /** The configured password, or the local default outside production. */
    private function password(string $key): string
    {
        $password = config("visions.demo.{$key}");

        if (filled($password)) {
            return $password;
        }

        if (app()->isProduction()) {
            throw new \RuntimeException('Set DEMO_PASSWORD and ADMIN_PASSWORD in .env before seeding a live site.');
        }

        return self::PASSWORD;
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
