<?php

use App\Support\Duration;

test('durations read like the prototype', function (int $minutes, string $text) {
    expect(Duration::format($minutes))->toBe($text);
})->with([
    [360, '6 hrs'],
    [390, '6 hrs 30 min'],
    [60, '1 hr'],
    [45, '45 min'],
]);

test('clock times use am and pm', function () {
    expect(Duration::clock('09:00'))->toBe('9:00 am')
        ->and(Duration::clock('18:30:00'))->toBe('6:30 pm')
        ->and(Duration::clock('12:00'))->toBe('12:00 pm')
        ->and(Duration::clock(0))->toBe('12:00 am');
});
