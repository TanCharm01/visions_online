<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: database/migrations/2026_12_09_100000_create_payments_table.php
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
 * One row per payment attempt. Card details are never stored: with Stripe they go
 * straight to Stripe's hosted page, and the simulated gateway only checks them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('gateway', 20);             // simulated | stripe
            $table->string('method', 20);              // card | cashapp
            $table->string('reference', 120)->unique(); // our reference, then the Stripe Checkout Session id
            $table->unsignedInteger('amount');         // cents
            $table->string('currency', 3);
            $table->string('status', 12)->default('pending')->index(); // pending | success | failed
            $table->json('gateway_payload')->nullable(); // what the gateway told us (no card data)
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
