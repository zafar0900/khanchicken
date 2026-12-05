<?php

use App\Support\Format;

it('writes rupees with lakh and crore commas and no paisa', function (float $amount, string $expected) {
    expect(Format::money($amount))->toBe($expected);
})->with([
    [0, 'Rs 0'],
    [999, 'Rs 999'],
    [1000, 'Rs 1,000'],
    [48750, 'Rs 48,750'],
    [100000, 'Rs 1,00,000'],
    [1234567, 'Rs 12,34,567'],
    [1000000000, 'Rs 1,00,00,00,000'],
    [48750.6, 'Rs 48,751'],
    [-2500, 'Rs -2,500'],
]);

it('shows kg up to 10,000 and tons after that', function (float $kg, string $expected) {
    expect(Format::weight($kg))->toBe($expected);
})->with([
    [0, '0 kg'],
    [200, '200 kg'],
    [12.5, '12.5 kg'],
    [9999.99, '9,999.99 kg'],
    [10000, '10 Ton'],
    [12345.678, '12.35 Ton'],
    [250000, '250 Ton'],
]);
