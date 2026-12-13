<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: database/migrations/2026_12_04_100000_create_stylist_tables.php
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
 * The read side of the marketplace: stylist pages, their services and add-ons,
 * portfolio, working hours and reviews. Money columns are integers in cents.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stylists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->string('business_name');
            $table->string('area');
            $table->string('tagline')->nullable();
            $table->text('bio')->nullable();
            $table->boolean('offers_studio')->default(true);
            $table->boolean('offers_house_call')->default(false);
            $table->unsignedInteger('travel_fee')->default(0);
            $table->string('coverage_areas')->nullable(); // comma list, as typed by the stylist
            $table->decimal('commission_rate', 5, 2);
            $table->boolean('is_active')->default(true)->index();
            $table->string('avatar_colour', 7)->default('#F6D9C9');
            $table->string('cover_art', 32)->default('knotless');
            $table->decimal('rating_avg', 2, 1)->nullable(); // cache, refreshed from reviews
            $table->unsignedInteger('review_count')->default(0); // cache
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stylist_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('category')->index();
            $table->string('description')->nullable();
            $table->unsignedInteger('price');
            $table->unsignedSmallInteger('duration_min');
            $table->string('art_key', 32)->default('knotless');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();

            $table->index(['stylist_id', 'is_active']);
        });

        Schema::create('service_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('price');
            $table->timestamps();
        });

        Schema::create('portfolio_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stylist_id')->constrained()->cascadeOnDelete();
            $table->string('path')->nullable();          // uploaded photo on the uploads disk
            $table->string('art_key', 32)->nullable();   // illustrated placeholder when there is no upload
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('weekly_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stylist_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday'); // 0 = Sunday … 6 = Saturday
            $table->time('start_time');
            $table->time('end_time');                // "last finish"
            $table->timestamps();

            $table->unique(['stylist_id', 'weekday']);
        });

        Schema::create('blocked_dates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stylist_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->timestamps();

            $table->unique(['stylist_id', 'date']);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            // A review written through the site belongs to one completed booking (ReviewPolicy).
            // The foreign key is added with the bookings table. Seeded reviews have none.
            $table->unsignedBigInteger('booking_id')->nullable()->unique();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('stylist_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('body');
            $table->string('service_name')->nullable(); // shown under the review
            $table->timestamps();

            $table->index(['stylist_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('blocked_dates');
        Schema::dropIfExists('weekly_hours');
        Schema::dropIfExists('portfolio_photos');
        Schema::dropIfExists('service_addons');
        Schema::dropIfExists('services');
        Schema::dropIfExists('stylists');
    }
};
