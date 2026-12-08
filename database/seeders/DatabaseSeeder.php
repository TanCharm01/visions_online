<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Demo data uses a well-known password, so it is never seeded into production.
        if (app()->isProduction()) {
            $this->command?->warn('Skipping demo seeders in production.');

            return;
        }

        $this->call([
            DemoAccountsSeeder::class,
            StylistsSeeder::class,
            BookingsSeeder::class,
        ]);
    }
}
