<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: tests/Feature/StudioProfileTest.php
 * AI Contribution: 70% AI-Assisted | 30% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the Pest test code: set-up with factories, HTTP calls and assertions.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove the scenarios this file must prove (what each page and rule
 *     has to do for the client). I also reviewed, tested and debugged this file by hand before
 *     each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

use App\Models\PortfolioPhoto;
use App\Models\Service;
use App\Models\Stylist;
use App\Models\User;
use App\Support\Art;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->stylist = Stylist::factory()->create(['area' => 'Oxon Hill', 'business_name' => 'Braids by Naa']);
    $this->other = Stylist::factory()->create();
    $this->me = $this->stylist->user;
});

function serviceForm(array $overrides = []): array
{
    return array_merge([
        'name' => 'Lemonade Braids',
        'category' => 'Braids',
        'price' => '275.50',
        'hours' => '4.5',
        'description' => 'Side-swept braids.',
        'is_active' => '1',
        'addons' => [
            ['name' => 'Curly ends', 'price' => '25'],
            ['name' => '', 'price' => ''], // empty row is ignored
        ],
    ], $overrides);
}

// ----- services -----

test('the stylist pages open', function (string $route) {
    $this->actingAs($this->me)->get(route($route))->assertOk();
})->with(['studio.services.index', 'studio.services.create', 'studio.portfolio', 'studio.profile']);

test('a stylist adds a service with add-ons, in dollars and hours', function () {
    $this->actingAs($this->me)->post(route('studio.services.store'), serviceForm())
        ->assertRedirect(route('studio.services.index'))->assertSessionHas('status');

    $service = $this->stylist->services()->where('name', 'Lemonade Braids')->sole();
    expect($service->price)->toBe(27550)
        ->and($service->duration_min)->toBe(270)
        ->and($service->is_active)->toBeTrue()
        ->and($service->art_key)->toBe(Art::forCategory('Braids'))
        ->and($service->addons->pluck('name')->all())->toBe(['Curly ends'])
        ->and($service->addons->first()->price)->toBe(2500);

    // It shows on her public page.
    $this->get(route('stylists.show', $this->stylist))->assertSee('Lemonade Braids');
});

test('service input is validated', function () {
    $this->actingAs($this->me)->post(route('studio.services.store'), serviceForm([
        'name' => '', 'category' => 'Tattoos', 'price' => '0', 'hours' => '4.1',
        'addons' => [['name' => '', 'price' => '10']],
    ]))->assertSessionHasErrors(['name', 'category', 'price', 'hours', 'addons.0.name']);

    expect($this->stylist->services()->where('name', '')->exists())->toBeFalse();
});

test('a stylist edits a service and its add-ons are replaced', function () {
    $service = Service::factory()->for($this->stylist)->create(['name' => 'Box Braids']);
    $service->addons()->create(['name' => 'Beads', 'price' => 1000]);

    $this->actingAs($this->me)->put(route('studio.services.update', $service), serviceForm([
        'name' => 'Big Box Braids', 'is_active' => '0', 'addons' => [['name' => 'Gold cuffs', 'price' => '15']],
    ]))->assertRedirect(route('studio.services.index'));

    $service->refresh();
    expect($service->name)->toBe('Big Box Braids')
        ->and($service->is_active)->toBeFalse()
        ->and($service->addons->pluck('name')->all())->toBe(['Gold cuffs']);
});

test('a stylist hides, shows and deletes her own service', function () {
    $service = Service::factory()->for($this->stylist)->create(['is_active' => true]);

    $this->actingAs($this->me)->post(route('studio.services.toggle', $service));
    expect($service->fresh()->is_active)->toBeFalse();

    $this->delete(route('studio.services.destroy', $service))->assertRedirect(route('studio.services.index'));
    expect(Service::find($service->id))->toBeNull();
});

test('a stylist cannot touch another stylist\'s service', function () {
    $theirs = Service::factory()->for($this->other)->create(['name' => 'Theirs', 'is_active' => true]);

    $this->actingAs($this->me)->get(route('studio.services.edit', $theirs))->assertForbidden();
    $this->put(route('studio.services.update', $theirs), serviceForm())->assertForbidden();
    $this->post(route('studio.services.toggle', $theirs))->assertForbidden();
    $this->delete(route('studio.services.destroy', $theirs))->assertForbidden();

    expect($theirs->fresh()->name)->toBe('Theirs')->and($theirs->fresh()->is_active)->toBeTrue();
});

test('customers cannot reach the stylist pages', function () {
    $this->actingAs(User::factory()->customer()->create())
        ->get(route('studio.services.index'))->assertForbidden();
});

// ----- portfolio -----

test('uploading photos stores them and replaces the sample placeholders', function () {
    Storage::fake(config('visions.uploads.disk'));
    $this->stylist->portfolioPhotos()->create(['art_key' => 'knotless', 'sort' => 1]);

    $this->actingAs($this->me)->post(route('studio.portfolio.store'), [
        'photos' => [UploadedFile::fake()->image('a.jpg', 800, 800), UploadedFile::fake()->image('b.png', 600, 900)],
    ])->assertRedirect()->assertSessionHas('status', '2 photos added to your portfolio.');

    $photos = $this->stylist->portfolioPhotos()->get();
    expect($photos)->toHaveCount(2)
        ->and($photos->every(fn ($p) => $p->path !== null))->toBeTrue();
    Storage::disk(config('visions.uploads.disk'))->assertExists($photos->first()->path);

    $this->get(route('stylists.show', ['stylist' => $this->stylist, 'tab' => 'portfolio']))
        ->assertSee($photos->first()->url(), false)
        ->assertDontSee('Sample photos are shown');
});

test('uploads must be real photos of a sensible size', function () {
    Storage::fake(config('visions.uploads.disk'));

    $this->actingAs($this->me)->post(route('studio.portfolio.store'), [
        'photos' => [UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf')],
    ])->assertSessionHasErrors('photos.0');

    $this->post(route('studio.portfolio.store'), ['photos' => [UploadedFile::fake()->image('tiny.jpg', 100, 100)]])
        ->assertSessionHasErrors('photos.0');

    $this->post(route('studio.portfolio.store'), ['photos' => [UploadedFile::fake()->image('huge.jpg', 800, 800)->size(6000)]])
        ->assertSessionHasErrors('photos.0');

    expect($this->stylist->portfolioPhotos()->count())->toBe(0);
});

test('the portfolio has a limit', function () {
    Storage::fake(config('visions.uploads.disk'));
    config(['visions.uploads.max_portfolio' => 2]);
    $this->stylist->portfolioPhotos()->create(['path' => 'portfolio/x.jpg', 'sort' => 1]);

    $this->actingAs($this->me)->post(route('studio.portfolio.store'), [
        'photos' => [UploadedFile::fake()->image('a.jpg', 800, 800), UploadedFile::fake()->image('b.jpg', 800, 800)],
    ])->assertSessionHasErrors('photos');

    expect($this->stylist->portfolioPhotos()->count())->toBe(1);
});

test('a stylist removes her own photo, and its file, but not someone else\'s', function () {
    Storage::fake(config('visions.uploads.disk'));
    $disk = Storage::disk(config('visions.uploads.disk'));
    $disk->put('portfolio/mine.jpg', 'x');
    $mine = $this->stylist->portfolioPhotos()->create(['path' => 'portfolio/mine.jpg', 'sort' => 1]);
    $theirs = $this->other->portfolioPhotos()->create(['art_key' => 'knotless', 'sort' => 1]);

    $this->actingAs($this->me)->delete(route('studio.portfolio.destroy', $theirs))->assertForbidden();
    expect(PortfolioPhoto::find($theirs->id))->not->toBeNull();

    $this->delete(route('studio.portfolio.destroy', $mine))->assertRedirect();
    expect(PortfolioPhoto::find($mine->id))->toBeNull();
    $disk->assertMissing('portfolio/mine.jpg');
});

// ----- profile -----

test('a stylist updates her profile', function () {
    $slug = $this->stylist->slug;

    $this->actingAs($this->me)->put(route('studio.profile.update'), [
        'business_name' => 'Naa Braids Studio',
        'area' => 'National Harbor',
        'tagline' => 'Neat knotless braids',
        'bio' => 'Ten years braiding.',
        'offers_studio' => '1',
        'offers_house_call' => '1',
        'travel_fee' => '20',
        'coverage_areas' => ' Oxon Hill,National Harbor , ',
    ])->assertRedirect()->assertSessionHas('status');

    $s = $this->stylist->fresh();
    expect($s->business_name)->toBe('Naa Braids Studio')
        ->and($s->area)->toBe('National Harbor')
        ->and($s->offers_house_call)->toBeTrue()
        ->and($s->travel_fee)->toBe(2000)
        ->and($s->coverage_areas)->toBe('Oxon Hill, National Harbor')
        ->and($s->slug)->toBe($slug);
});

test('profile rules: a place to work, and house-call details when offered', function () {
    $this->actingAs($this->me)->put(route('studio.profile.update'), [
        'business_name' => 'X', 'area' => 'Oxon Hill', 'offers_studio' => '0', 'offers_house_call' => '0',
    ])->assertSessionHasErrors('offers_studio');

    $this->put(route('studio.profile.update'), [
        'business_name' => 'X', 'area' => 'Atlantis', 'offers_studio' => '1', 'offers_house_call' => '1',
    ])->assertSessionHasErrors(['area', 'travel_fee', 'coverage_areas']);

    expect($this->stylist->fresh()->business_name)->toBe('Braids by Naa');
});

test('a stylist cannot change her commission or visibility through the profile form', function () {
    $this->actingAs($this->me)->put(route('studio.profile.update'), [
        'business_name' => 'Braids by Naa', 'area' => 'Oxon Hill', 'offers_studio' => '1', 'offers_house_call' => '0',
        'commission_rate' => '0', 'is_active' => '0',
    ]);

    $s = $this->stylist->fresh();
    expect((float) $s->commission_rate)->toBeGreaterThan(0.0)->and($s->is_active)->toBeTrue();
});
