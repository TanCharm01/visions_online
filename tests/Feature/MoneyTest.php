<?php

use App\Support\Money;

test('formats whole cedis without decimals like the prototype', function () {
    expect(Money::format(105000))->toBe('GHS 1,050');
});

test('shows pesewas when present', function () {
    expect(Money::format(5050))->toBe('GHS 50.50');
});

test('converts and calculates percentages in pesewas', function () {
    expect(Money::toMinor('650.5'))->toBe(65050)
        ->and(Money::percent(85000, 5))->toBe(4250);
});
