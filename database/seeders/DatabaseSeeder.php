<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: database/seeders/DatabaseSeeder.php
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
