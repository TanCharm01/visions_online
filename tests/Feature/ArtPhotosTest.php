<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: tests/Feature/ArtPhotosTest.php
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

use App\Models\Stylist;
use App\Support\Art;

test('every mapped style photo exists in public/images/styles', function () {
    foreach (array_unique(Art::PHOTOS) as $name) {
        expect(public_path("images/styles/{$name}.jpg"))->toBeFile();
    }
});

test('a style shows its own photo, and cornrow styles use the cornrows photo', function () {
    expect(Art::photo('knotless'))->toEndWith('/images/styles/braids.jpg')
        ->and(Art::photo('fulani'))->toEndWith('/images/styles/cornrows.jpg')
        ->and(Art::photo('goddess'))->toEndWith('/images/styles/updo.jpg')
        ->and(Art::photo('no-such-style'))->toBeNull();
});

test('a portfolio grid steps through different photos, starting with the style\'s own', function () {
    $count = count(array_unique(Art::PHOTOS));
    $grid = collect(range(0, $count - 1))->map(fn ($i) => Art::photo('knotless', $i));

    expect($grid->first())->toEndWith('/braids.jpg')
        ->and($grid->unique())->toHaveCount($count)
        ->and(Art::photoMirrored(0))->toBeFalse()
        ->and(Art::photoMirrored($count))->toBeTrue()
        ->and(Art::photo('knotless', $count))->toBe($grid->first());
});

test('the stylist page shows photos instead of illustrations', function () {
    $this->seed();
    $stylist = Stylist::where('slug', 'naa-adjeley-braids')->firstOrFail();

    $this->get(route('stylists.show', $stylist))->assertOk()
        ->assertSee('images/styles/braids.jpg', false)
        ->assertSee('art has-photo wide pv-cover', false)
        ->assertSee('Sample photos are shown');
});
