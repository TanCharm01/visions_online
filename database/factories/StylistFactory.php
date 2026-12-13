<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: database/factories/StylistFactory.php
 * AI Contribution: 75% AI-Assisted | 25% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the model factory definitions and states used by the tests.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove the test scenarios these states support. I also reviewed,
 *     tested and debugged this file by hand before each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

namespace Database\Factories;

use App\Models\Service;
use App\Models\Stylist;
use App\Models\User;
use App\Support\Art;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Stylist>
 */
class StylistFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->firstName().' '.fake()->randomElement(['Braids', 'Hair Studio', 'Locs', 'Hair Bar']);

        return [
            'user_id' => User::factory()->stylist(),
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'business_name' => $name,
            'area' => fake()->randomElement(config('visions.catalogue.areas')),
            'tagline' => 'Neat, gentle protective styles.',
            'bio' => fake()->sentence(16),
            'offers_studio' => true,
            'offers_house_call' => false,
            'travel_fee' => 0,
            'coverage_areas' => null,
            'commission_rate' => config('visions.commission.default_percent'),
            'is_active' => true,
            'avatar_colour' => fake()->randomElement(Art::AVATAR_COLOURS),
            'cover_art' => 'knotless',
            'approved_at' => now(),
        ];
    }

    public function houseCalls(int $travelFee = 4000, string $coverage = 'Oxon Hill, National Harbor'): static
    {
        return $this->state(fn () => [
            'offers_house_call' => true,
            'travel_fee' => $travelFee,
            'coverage_areas' => $coverage,
        ]);
    }

    public function houseCallsOnly(int $travelFee = 4000, string $coverage = 'Oxon Hill, National Harbor'): static
    {
        return $this->houseCalls($travelFee, $coverage)->state(fn () => ['offers_studio' => false]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    /** Working hours on the given weekdays (0 = Sunday). */
    public function withHours(array $weekdays = [1, 2, 3, 4, 5, 6], string $start = '09:00', string $end = '18:00'): static
    {
        return $this->afterCreating(function (Stylist $stylist) use ($weekdays, $start, $end) {
            foreach ($weekdays as $day) {
                $stylist->weeklyHours()->create(['weekday' => $day, 'start_time' => $start, 'end_time' => $end]);
            }
        });
    }

    /** One active service in the category at the price (cents). */
    public function withService(string $category = 'Braids', int $price = 65000, int $minutes = 360, ?string $name = null): static
    {
        return $this->afterCreating(function (Stylist $stylist) use ($category, $price, $minutes, $name) {
            Service::factory()->for($stylist)->create([
                'name' => $name ?? $category.' style',
                'category' => $category,
                'price' => $price,
                'duration_min' => $minutes,
                'art_key' => Art::forCategory($category),
            ]);
        });
    }
}
