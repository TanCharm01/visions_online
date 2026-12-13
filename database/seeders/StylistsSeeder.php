<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: database/seeders/StylistsSeeder.php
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

use App\Models\Review;
use App\Models\Stylist;
use App\Models\User;
use App\Support\Art;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The six stylists from the prototype, with its services, prices, hours, portfolio
 * placeholders and areas. Ratings come from real review rows (decision D10), so the
 * counts are smaller than the prototype's but the averages match.
 *
 * Re-running the seeder rebuilds these stylists' services, hours, portfolio and
 * seeded reviews (reviews without a booking).
 */
class StylistsSeeder extends Seeder
{
    /**
     * Service templates (prototype `T`). Price in US dollars (illustrative, typical for the
     * Washington DC area; the client sets the real prices), duration in hours.
     */
    public const SERVICES = [
        'knotless' => ['Knotless Braids', 'Braids', 250, 6, 'Feather-light braids that start flat at the root.'],
        'boho' => ['Boho Braids', 'Braids', 300, 7, 'Knotless braids with soft, curly boho ends.'],
        'box' => ['Box Braids', 'Braids', 220, 6.5, 'Classic square-parted protective braids.'],
        'fulani' => ['Fulani Braids', 'Cornrows', 180, 3.5, 'Centre-part cornrows with side tails and gold beads.'],
        'stitch' => ['Stitch Cornrows', 'Cornrows', 150, 3, 'Crisp, graphic stitched partings.'],
        'feedin' => ['Feed-in Braids', 'Cornrows', 140, 3, 'Tapered cornrows with a seamless, natural flow.'],
        'passion' => ['Passion Twists', 'Twists & Locs', 220, 5.5, 'Wavy, lightweight twists with bohemian movement.'],
        'faux' => ['Faux Locs', 'Twists & Locs', 260, 6, 'Soft, natural-looking faux locs.'],
        'locs' => ['Loc Retwist', 'Natural Hair', 100, 2.5, 'Tidy, healthy retwist for mature locs.'],
        'silk' => ['Silk Press', 'Natural Hair', 95, 2.5, 'Smooth, shiny, bouncy straight hair.'],
        'wash' => ['Wash and Style', 'Natural Hair', 70, 2, 'Cleanse, condition and a defined style.'],
        'goddess' => ['Goddess Braids', 'Updos & Styled', 200, 5, 'Sculpted braids swept into a crown.'],
        'bridal' => ['Bridal Updo', 'Updos & Styled', 180, 3, 'Elegant updo styled for your big day.'],
    ];

    /** Prototype add-ons (US dollars, illustrative), seeded per service (decision D2). */
    public const ADDONS = [
        'Curly ends' => 30,
        'Beads' => 15,
        'Gold cuffs' => 10,
        'Wash and blow-dry' => 35,
    ];

    /**
     * Prototype providers, placed around the client's base in Oxon Hill, Maryland.
     * days = [Sun … Sat] working flags; mult scales template prices; travel in dollars;
     * ratings = the seeded review scores.
     */
    public const STYLISTS = [
        'naa' => [
            'name' => 'Naa Adjeley Braids', 'area' => 'Oxon Hill',
            'tagline' => 'Knotless and boho braids, made gentle.',
            'bio' => 'Naa has braided for over a decade and is known for light, tension-free knotless braids. She works from her studio in Oxon Hill and travels to clients across Prince George\'s County.',
            'studio' => true, 'house' => true, 'travel' => 25, 'coverage' => 'Oxon Hill, National Harbor, Temple Hills, Fort Washington',
            'mult' => 1, 'svcs' => ['knotless', 'boho', 'box', 'passion'], 'cover' => 'knotless',
            'days' => [0, 0, 1, 1, 1, 1, 1], 'start' => '09:00', 'end' => '18:00',
            'ratings' => [5, 5, 5, 5, 5, 5, 5, 4],
        ],
        'esi' => [
            'name' => 'Esi Crown Studio', 'area' => 'Temple Hills',
            'tagline' => 'Sharp cornrows, stitch work and Fulani styles.',
            'bio' => 'Esi specialises in precise cornrows and heritage styles. Her Temple Hills studio is calm, spotless and built for long sittings.',
            'studio' => true, 'house' => false, 'travel' => 0, 'coverage' => '',
            'mult' => 0.95, 'svcs' => ['fulani', 'stitch', 'feedin', 'goddess'], 'cover' => 'fulani',
            'days' => [0, 1, 1, 1, 1, 1, 1], 'start' => '08:00', 'end' => '17:00',
            'ratings' => [5, 5, 5, 5, 4],
        ],
        'kukua' => [
            'name' => 'Kukua Twists & Locs', 'area' => 'Fort Washington',
            'tagline' => 'Twists and faux locs, brought to your door.',
            'bio' => 'Kukua is a mobile stylist. She brings everything she needs to your home and sets up in under ten minutes.',
            'studio' => false, 'house' => true, 'travel' => 35, 'coverage' => 'Fort Washington, Oxon Hill, National Harbor, Temple Hills',
            'mult' => 1, 'svcs' => ['passion', 'faux', 'locs', 'boho'], 'cover' => 'passion',
            'days' => [1, 0, 1, 1, 1, 1, 1], 'start' => '09:00', 'end' => '18:00',
            'ratings' => [5, 5, 5, 5, 4, 4],
        ],
        'yaa' => [
            'name' => 'Yaa Updo Atelier', 'area' => 'National Harbor',
            'tagline' => 'Goddess braids, bridal updos and silk press.',
            'bio' => 'Yaa styles brides and event guests across the DC area. Book her early in wedding season.',
            'studio' => true, 'house' => true, 'travel' => 45, 'coverage' => 'National Harbor, Oxon Hill, Alexandria, Washington, DC',
            'mult' => 1.25, 'svcs' => ['goddess', 'bridal', 'silk', 'knotless'], 'cover' => 'goddess',
            'days' => [0, 0, 0, 1, 1, 1, 1], 'start' => '10:00', 'end' => '19:00',
            'ratings' => [5, 5, 5, 5, 5, 5, 4],
        ],
        'abena' => [
            'name' => 'Abena Hair Bar', 'area' => 'Washington, DC',
            'tagline' => 'Box braids and feed-ins at friendly prices.',
            'bio' => 'Abena runs a busy studio in Southeast DC with fast, neat box braids and feed-ins.',
            'studio' => true, 'house' => false, 'travel' => 0, 'coverage' => '',
            'mult' => 0.85, 'svcs' => ['box', 'feedin', 'stitch', 'fulani'], 'cover' => 'box',
            'days' => [0, 1, 1, 1, 1, 1, 1], 'start' => '08:00', 'end' => '18:00',
            'ratings' => [5, 5, 4, 5, 4],
        ],
        'efia' => [
            'name' => 'Efia Natural Roots', 'area' => 'Alexandria',
            'tagline' => 'Locs, silk press and healthy natural hair.',
            'bio' => 'Efia focuses on healthy natural hair, locs and gentle styling in Old Town Alexandria.',
            'studio' => true, 'house' => true, 'travel' => 30, 'coverage' => 'Alexandria, National Harbor',
            'mult' => 0.9, 'svcs' => ['locs', 'silk', 'wash', 'passion'], 'cover' => 'locs',
            'days' => [0, 1, 1, 1, 1, 1, 0], 'start' => '09:00', 'end' => '17:00',
            'ratings' => [5, 5, 5, 4, 5],
        ],
    ];

    /** Review text by score; picked in turn so each stylist gets a varied set. */
    private const REVIEW_TEXT = [
        5 => [
            'Gentle hands and so patient. The finish looked exactly like the photos on her page.',
            'Always on time. I book her every time I need a new style.',
            'Easy to book, and the calendar showed exactly when she was free.',
            'My braids were neat, light and not tight at all. I slept well the same night.',
            'She explained the aftercare and the style lasted almost eight weeks.',
            'Clean space, good music and the time flew. Worth every penny.',
            'The travel fee was clear upfront and she arrived with everything she needed.',
            'Parts were crisp and even. I have had so many compliments.',
        ],
        4 => [
            'Lovely result. It took a little longer than the estimate, but she kept me updated.',
            'Great work and fair price. Parking near the studio was the only tricky part.',
        ],
    ];

    public function run(): void
    {
        $reviewers = User::whereIn('email', array_keys(DemoAccountsSeeder::REVIEWERS))->get()->values();
        if ($reviewers->isEmpty()) {
            $this->command?->warn('Run DemoAccountsSeeder first: no reviewer accounts found.');

            return;
        }

        $textIndex = [5 => 0, 4 => 0];
        $index = 0;

        foreach (self::STYLISTS as $handle => $data) {
            DB::transaction(function () use ($handle, $data, $index, $reviewers, &$textIndex) {
                $user = User::where('email', "{$handle}@visions.test")->firstOrFail();
                $stylist = $this->stylist($user, $data, $index);

                $this->services($stylist, $data);
                $this->hours($stylist, $data);
                $this->portfolio($stylist, $data);
                $this->reviews($stylist, $data, $reviewers, $index, $textIndex);
            });
            $index++;
        }
    }

    private function stylist(User $user, array $data, int $index): Stylist
    {
        $stylist = Stylist::firstOrNew(['user_id' => $user->id]);
        $stylist->forceFill([
            'slug' => Str::slug($data['name']),
            'business_name' => $data['name'],
            'area' => $data['area'],
            'tagline' => $data['tagline'],
            'bio' => $data['bio'],
            'offers_studio' => $data['studio'],
            'offers_house_call' => $data['house'],
            'travel_fee' => $data['travel'] * 100,
            'coverage_areas' => $data['coverage'] ?: null,
            'commission_rate' => config('visions.commission.default_percent'),
            'is_active' => true,
            'avatar_colour' => Art::AVATAR_COLOURS[$index % count(Art::AVATAR_COLOURS)],
            'cover_art' => $data['cover'],
            'approved_at' => $stylist->approved_at ?? now()->subMonths(6 - $index),
        ])->save();

        return $stylist;
    }

    private function services(Stylist $stylist, array $data): void
    {
        $stylist->services()->delete();

        foreach ($data['svcs'] as $sort => $key) {
            [$name, $category, $price, $hours, $description] = self::SERVICES[$key];

            $service = $stylist->services()->create([
                'name' => $name,
                'category' => $category,
                'description' => $description,
                // Scaled by the stylist's multiplier and rounded to the nearest $5, in cents.
                'price' => (int) (round($price * $data['mult'] / 5) * 5) * 100,
                'duration_min' => (int) round($hours * 60),
                'art_key' => $key,
                'is_active' => true,
                'sort' => $sort,
            ]);

            foreach ($this->addonsFor($key, $category) as $addon => $dollars) {
                $service->addons()->create(['name' => $addon, 'price' => $dollars * 100]);
            }
        }
    }

    /** Styling add-ons for braids, twists and updos; natural-hair services only get the wash. */
    private function addonsFor(string $key, string $category): array
    {
        if ($key === 'wash') {
            return [];
        }

        if ($category === 'Natural Hair') {
            return ['Wash and blow-dry' => self::ADDONS['Wash and blow-dry']];
        }

        return self::ADDONS;
    }

    private function hours(Stylist $stylist, array $data): void
    {
        $stylist->weeklyHours()->delete();

        foreach ($data['days'] as $weekday => $works) {
            if ($works) {
                $stylist->weeklyHours()->create([
                    'weekday' => $weekday,
                    'start_time' => $data['start'],
                    'end_time' => $data['end'],
                ]);
            }
        }
    }

    /** Eight illustrated placeholders, cycling through the stylist's services (prototype mkPhotos). */
    private function portfolio(Stylist $stylist, array $data): void
    {
        $stylist->portfolioPhotos()->whereNull('path')->delete();

        for ($i = 0; $i < 8; $i++) {
            $stylist->portfolioPhotos()->create([
                'art_key' => $data['svcs'][$i % count($data['svcs'])],
                'sort' => $i,
            ]);
        }
    }

    private function reviews(Stylist $stylist, array $data, $reviewers, int $index, array &$textIndex): void
    {
        Review::withoutEvents(fn () => $stylist->reviews()->whereNull('booking_id')->delete());
        $services = $stylist->services()->pluck('name')->values();

        foreach ($data['ratings'] as $n => $rating) {
            $texts = self::REVIEW_TEXT[$rating];
            $review = new Review([
                'rating' => $rating,
                'body' => $texts[$textIndex[$rating]++ % count($texts)],
                'service_name' => $services[$n % $services->count()],
            ]);
            $review->customer()->associate($reviewers[($n + $index) % $reviewers->count()]);
            $review->stylist()->associate($stylist);
            $review->created_at = now()->subDays(6 + $n * 11 + $index * 3)->setTime(15, 0);
            Review::withoutEvents(fn () => $review->save());
        }

        $stylist->refreshRating();
    }
}
