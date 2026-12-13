<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: database/migrations/2026_12_11_100000_create_stylist_applications_table.php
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
 * "Become a stylist" applications. A logged-in customer applies; the admin approves
 * (which creates her stylist page and upgrades her account) or rejects.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stylist_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('business_name');
            $table->string('owner_name');
            $table->string('email');
            $table->string('phone', 40);
            $table->json('categories');
            $table->boolean('offers_studio')->default(false);
            $table->boolean('offers_house_call')->default(false);
            $table->string('area');
            $table->text('bio')->nullable();
            $table->string('status', 12)->default('pending')->index(); // pending | approved | rejected
            $table->string('decision_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('stylist_id')->nullable()->constrained()->nullOnDelete(); // set on approval
            $table->timestamps();
        });

        Schema::create('application_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('stylist_applications')->cascadeOnDelete();
            $table->string('path');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_photos');
        Schema::dropIfExists('stylist_applications');
    }
};
