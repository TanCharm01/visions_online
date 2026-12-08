<?php

use App\Support\Money;

test('formats whole dollars without decimals like the prototype', function () {
    expect(Money::format(105000))->toBe('$1,050');
});

test('shows cents when present', function () {
    expect(Money::format(5050))->toBe('$50.50')
        ->and(Money::format(-2500))->toBe('-$25');
});

test('converts and calculates percentages in cents', function () {
    expect(Money::toMinor('650.5'))->toBe(65050)
        ->and(Money::percent(85000, 5))->toBe(4250);
});
