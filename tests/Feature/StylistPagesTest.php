<?php

use App\Models\Review;
use App\Models\Service;
use App\Models\Stylist;
use App\Models\User;
use Database\Seeders\DemoAccountsSeeder;
use Database\Seeders\StylistsSeeder;

function review(Stylist $stylist, int $rating, string $body = 'Lovely work.'): Review
{
    $review = new Review(['rating' => $rating, 'body' => $body, 'service_name' => 'Knotless Braids']);
    $review->customer()->associate(User::factory()->create(['name' => 'Akosua Darko']));
    $review->stylist()->associate($stylist);
    $review->save();

    return $review;
}

test('the seeder creates the six prototype stylists with ratings from real reviews', function () {
    $this->seed([DemoAccountsSeeder::class, StylistsSeeder::class]);

    $naa = Stylist::where('slug', 'naa-adjeley-braids')->firstOrFail();

    expect(Stylist::count())->toBe(6)
        ->and($naa->review_count)->toBe($naa->reviews()->count())
        ->and($naa->ratingLabel())->toBe('4.9')
        ->and($naa->activeServices()->pluck('name')->all())->toBe(['Knotless Braids', 'Boho Braids', 'Box Braids', 'Passion Twists'])
        ->and($naa->services()->first()->price)->toBe(25000)
        ->and($naa->weeklyHours()->count())->toBe(5)
        ->and($naa->portfolioPhotos()->count())->toBe(8);

    // Prices scale by the stylist's multiplier, rounded to $5: Yaa (×1.25) silk press 95 → 118.75 → $120.
    expect(Service::where('name', 'Silk Press')->whereHas('stylist', fn ($q) => $q->where('slug', 'yaa-updo-atelier'))->value('price'))->toBe(12000);

    // Running it again does not duplicate anything.
    $this->seed(StylistsSeeder::class);
    expect(Stylist::count())->toBe(6)->and($naa->services()->count())->toBe(4);
});

test('the cached rating follows review rows', function () {
    $stylist = Stylist::factory()->create();
    expect($stylist->ratingLabel())->toBe('New');

    review($stylist, 5);
    $last = review($stylist, 4);
    expect($stylist->fresh()->ratingLabel())->toBe('4.5')->and($stylist->fresh()->review_count)->toBe(2);

    $last->delete();
    expect($stylist->fresh()->ratingLabel())->toBe('5.0')->and($stylist->fresh()->review_count)->toBe(1);
});

test('home lists top-rated stylists, category counts and real five-star reviews', function () {
    $top = Stylist::factory()->withHours()->withService('Braids', 25000)->create(['business_name' => 'Top Braids Studio']);
    $other = Stylist::factory()->withHours()->withService('Cornrows', 14000)->create(['business_name' => 'Second Cornrow Bar']);
    review($top, 5, 'Best knotless I have ever had.');
    review($other, 4, 'Good but slow.');

    $this->get('/')
        ->assertOk()
        ->assertSeeInOrder(['Top-rated this month', 'Top Braids Studio', 'Second Cornrow Bar'])
        ->assertSee('From <b>$250</b>', false)
        ->assertSee('2 stylists')
        ->assertSee('Best knotless I have ever had.')
        ->assertDontSee('Good but slow.')
        ->assertSee('Akosua D.');
});

test('hidden stylists and stylists without active services are not listed', function () {
    Stylist::factory()->withService()->inactive()->create(['business_name' => 'Hidden Hair']);
    $empty = Stylist::factory()->create(['business_name' => 'No Services Yet']);
    Service::factory()->for($empty)->hidden()->create();

    $this->get('/')->assertDontSee('Hidden Hair')->assertDontSee('No Services Yet');
    $this->get('/stylists')->assertDontSee('Hidden Hair')->assertDontSee('No Services Yet');
});

test('the profile shows active services, portfolio, calendar, reviews and about', function () {
    $stylist = Stylist::factory()->houseCalls(2500, 'Oxon Hill, National Harbor')->withHours([1, 2], '09:00', '18:00')->create([
        'business_name' => 'Naa Test Braids',
        'bio' => 'Ten years of gentle braiding.',
    ]);
    Service::factory()->for($stylist)->create(['name' => 'Knotless Braids', 'price' => 25000, 'duration_min' => 390]);
    Service::factory()->for($stylist)->hidden()->create(['name' => 'Secret Style']);
    $stylist->portfolioPhotos()->create(['art_key' => 'boho', 'sort' => 0]);
    review($stylist, 5, 'Gentle hands.');

    $this->get(route('stylists.show', $stylist))
        ->assertOk()
        ->assertSee('Naa Test Braids')
        ->assertSee('Knotless Braids')
        ->assertSee('6 hrs 30 min')
        ->assertSee('$250')
        ->assertDontSee('Secret Style')
        ->assertSee('Enlarge portfolio photo 1 of 1')
        ->assertSee('Pick a day, then a start time.')
        ->assertSee('Gentle hands.')
        ->assertSee('Ten years of gentle braiding.')
        ->assertSee('Oxon Hill, National Harbor. Travel fee $25.')
        ->assertSee('role="tablist"', false);
});

test('the profile opens on the tab in the query string', function () {
    $stylist = Stylist::factory()->withService()->create();

    $this->get(route('stylists.show', [$stylist, 'tab' => 'reviews']))
        ->assertOk()
        ->assertSee('id="tab-reviews" aria-controls="panel-reviews"', false)
        ->assertSee("), 'reviews')", false);

    // Unknown tabs fall back to Services.
    $this->get(route('stylists.show', [$stylist, 'tab' => 'nope']))
        ->assertSee("), 'services')", false);
});

test('a hidden profile is a 404 for the public but visible to its owner and admins', function () {
    $stylist = Stylist::factory()->withService()->inactive()->create();

    $this->get(route('stylists.show', $stylist))->assertNotFound();
    $this->actingAs(User::factory()->customer()->create())->get(route('stylists.show', $stylist))->assertNotFound();
    $this->actingAs($stylist->user)->get(route('stylists.show', $stylist))->assertOk()->assertSee('This page is hidden.');
    $this->actingAs(User::factory()->admin()->create())->get(route('stylists.show', $stylist))->assertOk();
});

test('unknown stylist slugs are a 404', function () {
    $this->get('/stylists/no-such-stylist')->assertNotFound();
});
