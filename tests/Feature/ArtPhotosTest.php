<?php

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
