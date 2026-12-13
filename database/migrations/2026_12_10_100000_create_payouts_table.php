<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: database/migrations/2026_12_10_100000_create_payouts_table.php
 * AI Contribution: 70% AI-Assisted | 30% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the Schema Builder code for the tables, keys and indexes.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove the database design (tables, money in cents, the unique
 *     booking_slots lock) in PLAN.md. I also reviewed, tested and debugged this file by hand
 *     before each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row each time the admin pays a stylist for a batch of completed bookings.
 * The bookings in the batch point back here through bookings.payout_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stylist_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('booking_count');
            $table->unsignedInteger('gross');       // what the clients paid in total, cents
            $table->unsignedInteger('commission');  // platform commission + booking fees, cents
            $table->unsignedInteger('collected');   // balances the stylist took in person on the day, cents
            $table->integer('amount');              // what Visions sent the stylist, cents
            $table->timestamp('paid_at')->nullable(); // always set; nullable so MySQL doesn't auto-update it
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payouts');
    }
};
