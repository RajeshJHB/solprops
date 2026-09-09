<?php

use App\Support\UtilityTariffCalculator;

function sampleElectricityBands(): array
{
    return [
        ['units' => 500, 'cost_per_unit' => 2.3187, 'factor' => 1],
        ['units' => 1000, 'cost_per_unit' => 2.6611, 'factor' => 1],
        ['units' => 2000, 'cost_per_unit' => 2.8574, 'factor' => 1],
        ['units' => 3000, 'cost_per_unit' => 2.9574, 'factor' => 1],
        ['units' => null, 'cost_per_unit' => 3.1234, 'factor' => 1],
    ];
}

test('usage of zero costs nothing', function () {
    expect((new UtilityTariffCalculator)->cost(0, sampleElectricityBands(), 1.15, true))->toBe(0.0);
});

test('the first band is billed at its own rate and factor', function () {
    expect((new UtilityTariffCalculator)->cost(100, sampleElectricityBands(), 1.15, true))->toBe(266.65);
});

test('usage that crosses bands stacks each configured slice', function () {
    expect((new UtilityTariffCalculator)->cost(501, sampleElectricityBands(), 1.15, true))->toBe(1336.31);
});

test('the last band takes all remaining usage', function () {
    expect((new UtilityTariffCalculator)->cost(3500, sampleElectricityBands(), 1.15, true))->toBe(11346.36);
});

test('a single open-ended band uses its cost and factor only', function () {
    $bands = [
        ['units' => null, 'cost_per_unit' => 2, 'factor' => 2],
    ];

    expect((new UtilityTariffCalculator)->cost(10, $bands, 1.15, false))->toBe(40.0);
});

test('tax is excluded unless include tax is selected', function () {
    expect((new UtilityTariffCalculator)->cost(100, sampleElectricityBands(), 1.15, false))->toBe(231.87)
        ->and((new UtilityTariffCalculator)->cost(100, sampleElectricityBands(), 1.15, true))->toBe(266.65);
});

test('published kwh blocks use the top of each range not the band width', function () {
    $bands = [
        ['units' => 500, 'cost_per_unit' => 288.27, 'factor' => 0.01],
        ['units' => 1000, 'cost_per_unit' => 330.82, 'factor' => 0.01],
        ['units' => 2000, 'cost_per_unit' => 355.23, 'factor' => 0.01],
        ['units' => 3000, 'cost_per_unit' => 374.79, 'factor' => 0.01],
        ['units' => null, 'cost_per_unit' => 393.19, 'factor' => 0.01],
    ];

    expect((new UtilityTariffCalculator)->cost(1200, $bands, 1, false))->toBe(3805.91)
        ->and((new UtilityTariffCalculator)->cost(400, $bands, 1, false))->toBe(1153.08);
});
