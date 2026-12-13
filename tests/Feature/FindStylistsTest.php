<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: tests/Feature/FindStylistsTest.php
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

use App\Livewire\FindStylists;
use App\Models\Stylist;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    Carbon::setTestNow('2026-12-02 10:00'); // Wednesday

    // Studio only, Oxon Hill, braids from $250, rated 5.0, works every day.
    $this->naa = Stylist::factory()->withHours([0, 1, 2, 3, 4, 5, 6])->withService('Braids', 25000, 360, 'Knotless Braids')
        ->create(['business_name' => 'Naa Braids', 'area' => 'Oxon Hill', 'rating_avg' => 5.0, 'review_count' => 10]);
    // House calls only, based in Fort Washington, covers National Harbor, twists from $220, works Saturdays only.
    $this->kukua = Stylist::factory()->houseCallsOnly(3500, 'Fort Washington, National Harbor')->withHours([6])->withService('Twists & Locs', 22000, 330, 'Passion Twists')
        ->create(['business_name' => 'Kukua Twists', 'area' => 'Fort Washington', 'rating_avg' => 4.7, 'review_count' => 40]);
    // Studio, Washington DC, cornrows from $140, rated 4.6, works Thursdays.
    $this->abena = Stylist::factory()->withHours([4])->withService('Cornrows', 14000, 180, 'Feed-in Braids')
        ->create(['business_name' => 'Abena Hair Bar', 'area' => 'Washington, DC', 'rating_avg' => 4.6, 'review_count' => 5]);
    $this->abena->user->update(['name' => 'Abena Owusu']);
});

afterEach(fn () => Carbon::setTestNow());

function names($component): array
{
    return $component->viewData('results')->pluck('business_name')->all();
}

test('the page renders the component with every stylist', function () {
    $this->get('/stylists')->assertOk()->assertSeeLivewire(FindStylists::class)->assertSee('3 stylists');
});

test('filters by service category, where and area', function () {
    expect(names(Livewire::test(FindStylists::class)->call('setCategory', 'Cornrows')))->toBe(['Abena Hair Bar'])
        ->and(names(Livewire::test(FindStylists::class)->call('setMode', 'house')))->toBe(['Kukua Twists'])
        ->and(names(Livewire::test(FindStylists::class)->call('setMode', 'studio')))->toEqualCanonicalizing(['Naa Braids', 'Abena Hair Bar']);

    // Area matches the studio area, or a house-call stylist's coverage list.
    expect(names(Livewire::test(FindStylists::class)->set('area', 'National Harbor')))->toBe(['Kukua Twists'])
        ->and(names(Livewire::test(FindStylists::class)->set('area', 'Oxon Hill')))->toBe(['Naa Braids']);
});

test('a stylist found by travelling to the searched area says so on the card', function () {
    Livewire::test(FindStylists::class)->set('area', 'National Harbor')
        ->assertSee('Travels to National Harbor')
        ->assertSee('View profile') // the detailed card
        ->assertDontSee('House calls');

    Livewire::test(FindStylists::class)
        ->assertSee('House calls')
        ->assertDontSee('Travels to');
});

test('typing a place name finds stylists based there or travelling there', function () {
    $component = Livewire::test(FindStylists::class)->set('q', 'national harbor');

    expect(names($component))->toBe(['Kukua Twists']);
    $component->assertSee('Travels to National Harbor');

    expect(names(Livewire::test(FindStylists::class)->set('q', 'Oxon')))->toBe(['Naa Braids']);
});

test('filters by maximum starting price; the top of the slider means any price', function () {
    expect(names(Livewire::test(FindStylists::class)->set('max', 225)))->toEqualCanonicalizing(['Kukua Twists', 'Abena Hair Bar'])
        ->and(names(Livewire::test(FindStylists::class)->set('max', 150)))->toBe(['Abena Hair Bar'])
        ->and(names(Livewire::test(FindStylists::class)->set('max', 400)))->toHaveCount(3);
});

test('searches business name, owner name and service names', function () {
    expect(names(Livewire::test(FindStylists::class)->set('q', 'naa')))->toBe(['Naa Braids'])
        ->and(names(Livewire::test(FindStylists::class)->set('q', 'owusu')))->toBe(['Abena Hair Bar'])
        ->and(names(Livewire::test(FindStylists::class)->set('q', 'passion')))->toBe(['Kukua Twists'])
        ->and(names(Livewire::test(FindStylists::class)->set('q', 'zzz')))->toBe([]);
});

test('sorts by recommended, rating, price and soonest date', function () {
    expect(names(Livewire::test(FindStylists::class)))->toBe(['Naa Braids', 'Kukua Twists', 'Abena Hair Bar'])
        ->and(names(Livewire::test(FindStylists::class)->set('sort', 'rate')))->toBe(['Naa Braids', 'Kukua Twists', 'Abena Hair Bar'])
        ->and(names(Livewire::test(FindStylists::class)->set('sort', 'lo')))->toBe(['Abena Hair Bar', 'Kukua Twists', 'Naa Braids'])
        // Naa: Thu 3 Dec (tomorrow, any day). Abena: Thu 3 Dec. Kukua: Sat 5 Dec.
        ->and(names(Livewire::test(FindStylists::class)->set('sort', 'soon'))[2])->toBe('Kukua Twists');
});

test('filters come from the query string, and bad values are ignored', function () {
    Livewire::withQueryParams(['category' => 'Cornrows', 'mode' => 'studio', 'area' => 'Washington, DC'])
        ->test(FindStylists::class)
        ->assertSet('category', 'Cornrows')
        ->assertSee('Abena Hair Bar')
        ->assertDontSee('Naa Braids');

    Livewire::withQueryParams(['category' => 'Rocket', 'mode' => 'moon', 'area' => 'Mars', 'sort' => 'x', 'max' => 5])
        ->test(FindStylists::class)
        ->assertSet('category', '')
        ->assertSet('mode', '')
        ->assertSet('area', '')
        ->assertSet('sort', 'rec')
        ->assertSet('max', 100);
});

test('shows an empty state and clears filters', function () {
    Livewire::test(FindStylists::class)
        ->set('q', 'nobody')
        ->assertSee('No stylists match yet')
        ->call('resetFilters')
        ->assertSet('q', '')
        ->assertSee('3 stylists');
});

test('cards show next available date and starting price', function () {
    Livewire::test(FindStylists::class)
        ->assertSee('Next available Thu 3 Dec')
        ->assertSee('Next available Sat 5 Dec')
        ->assertSee('From <b>$140</b>', false);
});

test('hidden stylists never appear in search', function () {
    Stylist::factory()->withService()->inactive()->create(['business_name' => 'Hidden Hair']);

    expect(names(Livewire::test(FindStylists::class)->set('q', 'Hidden')))->toBe([]);
});
