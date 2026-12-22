<?php

use GeneralPurposeIO\Contracts\IntegratedCircuits\Sensor;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Breakouts\VEML7700Configuration;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Breakouts\VEML7700PowerSaving;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700Gain;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700IntegrationTime;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700Persistence;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700PowerSavingMode;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700Range;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Tests\Support\FakeVEML7700;
use DeptOfScrapyardRobotics\Sensors\VEML7700\VEML7700;
use DeptOfScrapyardRobotics\Sensors\VEML7700\VEML7700Exception;
use DeptOfScrapyardRobotics\Sensors\VEML7700\VEML7700Reading;
use DeptOfScrapyardRobotics\Sensors\VEML7700\VEML7700Transport;

it('boots shut down, writes its registers, starts, and reads the configuration back', function (): void {
    [$veml, $chip] = sensor();

    expect($veml)->toBeInstanceOf(Sensor::class)
        ->and($veml->hasBooted())->toBeTrue()
        ->and($chip->transactions)->toBe([
            ['w 00 1301', 'w 01 0000', 'w 02 0000', 'w 03 0000', 'w 00 1300'],
            ['r 00'],
        ]);
});

it('refuses a sensor that is not on the bus', function (): void {
    sensor(fn (FakeVEML7700 $chip) => $chip->present = false);
})->throws(VEML7700Exception::class, 'write of ALS_CONF, ALS_WH, ALS_WL, POWER_SAVING, ALS_CONF: the bus did not take it');

it('refuses a chip that does not keep its configuration', function (): void {
    sensor(fn (FakeVEML7700 $chip) => $chip->keeps = false);
})->throws(VEML7700Exception::class, 'wrote 0x1300, it reads 0x0001');

it('has nothing to collect until the first result is whole, then reads both channels in one transaction', function (): void {
    [$veml, $chip] = sensor();

    expect($veml->collect())->toBeNull();

    $reading = $veml->measure();

    expect($chip->last())->toBe(['r 04', 'r 05'])
        ->and($reading->light)->toBe(74)
        ->and($reading->white)->toBe(185)
        ->and($reading->uncorrected())->toEqualWithDelta(159.13, 0.01)
        ->and($veml->collect())->toBeInstanceOf(VEML7700Reading::class);
});

it('restarts the chip for a change of settings, in one transaction, and waits again', function (): void {
    [$veml, $chip] = sensor();
    $veml->measure();

    $veml->configure(quick(VEML7700Gain::DOUBLE));

    expect($chip->last())->toBe(['w 00 0B01', 'w 00 0B00'])
        ->and($veml->collect())->toBeNull()
        ->and($veml->measure()->light)->toBe(1190);
});

it('shuts down, refuses to measure, and wakes with the same settings', function (): void {
    [$veml, $chip] = sensor();

    $veml->shutdown();

    expect($chip->last())->toBe(['w 00 1301'])
        ->and(fn () => $veml->measure())->toThrow(VEML7700Exception::class, 'is shut down');

    $veml->wake();

    expect($chip->last())->toBe(['w 00 1301', 'w 00 1300'])
        ->and($veml->measure()->light)->toBe(74);
});

it('refuses to measure before it is booted', function (): void {
    (new VEML7700(new VEML7700Transport(new FakeVEML7700)))->measure();
})->throws(VEML7700Exception::class, 'call boot() or wake() first');

it('sets and reads the power saving mode', function (): void {
    [$veml, $chip] = sensor();

    $veml->setPowerSaving(new VEML7700PowerSaving(true, VEML7700PowerSavingMode::MODE_3));

    expect($chip->last())->toBe(['w 00 1301', 'w 03 0005', 'w 00 1300'])
        ->and($veml->powerSaving())->toEqual(new VEML7700PowerSaving(true, VEML7700PowerSavingMode::MODE_3));
});

it('watches a window, reads a crossing once, and stops', function (): void {
    [$veml, $chip] = sensor();

    $veml->watch(100, 2_000, VEML7700Persistence::FOUR_TIMES);

    expect($chip->last())->toBe(['w 00 1323', 'w 01 07D0', 'w 02 0064', 'w 00 1322']);

    $chip->registers[0x06] = 0xBE14;

    expect($veml->interruptStatus()->below)->toBeTrue()
        ->and($veml->interruptStatus()->crossed())->toBeFalse();

    $veml->unwatch();

    expect($chip->registers[0x00])->toBe(0x1300);
});

it('refuses a window that runs downward or leaves 16 bits', function (int $low, int $high): void {
    sensor()[0]->watch($low, $high);
})->with([[200, 100], [-1, 100], [0, 65_536]])->throws(VEML7700Exception::class, 'must run upward within 0 to 65535');

it('reads the ID register', function (): void {
    expect(sensor()[0]->identity() & 0xFF)->toBe(0x81);
});

it('returns a ranged reading at once when the settings already fit', function (): void {
    [$veml, $chip] = sensor(fn (FakeVEML7700 $chip) => $chip->lux = 5_000);

    expect($veml->measureRanged()->light)->toBe(2_325)
        ->and($veml->configuration())->toEqual(quick());
});

it('steps the sensitivity until the counts fit', function (): void {
    [$veml, $chip] = sensor(fn (FakeVEML7700 $chip) => $chip->lux = 100);

    expect($veml->collectRanged())->toBeNull();

    $reading = $veml->measureRanged();

    expect($reading->light)->toBe(186)
        ->and(VEML7700Range::of($reading->configuration))->toBe(VEML7700Range::EIGHTH_100MS);
});

it('starts ranging where the flow chart does when its settings are not a step, keeping the window', function (): void {
    [$veml, $chip] = sensor(fn (FakeVEML7700 $chip) => $chip->lux = 1_000, quick(VEML7700Gain::NORMAL));
    $veml->watch(0, 9_000);

    $configuration = $veml->measureRanged()->configuration;

    expect(VEML7700Range::of($configuration))->toBe(VEML7700Range::EIGHTH_100MS)
        ->and($configuration->interrupts)->toBeTrue()
        ->and($chip->registers[0x01])->toBe(4_500)
        ->and($veml->window())->toBe([0, 4_500]);
});

it('picks the next step from the counts', function (VEML7700Range $range, int $counts, VEML7700Range $next): void {
    expect($range->after($counts))->toBe($next);
})->with([
    'dim: gain first' => [VEML7700Range::EIGHTH_100MS, 100, VEML7700Range::QUARTER_100MS],
    'dim at full gain: then time' => [VEML7700Range::DOUBLE_100MS, 100, VEML7700Range::DOUBLE_200MS],
    'fits, just' => [VEML7700Range::EIGHTH_100MS, 101, VEML7700Range::EIGHTH_100MS],
    'fits, at the top' => [VEML7700Range::EIGHTH_100MS, 10_000, VEML7700Range::EIGHTH_100MS],
    'bright' => [VEML7700Range::EIGHTH_100MS, 10_001, VEML7700Range::EIGHTH_50MS],
    'dark at the end' => [VEML7700Range::DOUBLE_800MS, 0, VEML7700Range::DOUBLE_800MS],
    'blinding at the end' => [VEML7700Range::EIGHTH_25MS, 65_535, VEML7700Range::EIGHTH_25MS],
    'saturated on a sensitive step' => [VEML7700Range::DOUBLE_800MS, 65_535, VEML7700Range::EIGHTH_100MS],
    'saturated at the start' => [VEML7700Range::EIGHTH_100MS, 65_535, VEML7700Range::EIGHTH_50MS],
]);

it('corrects the two low gains and leaves the others linear', function (): void {
    $low = new VEML7700Reading(10_000, 0, new VEML7700Configuration(VEML7700Gain::EIGHTH, VEML7700IntegrationTime::MS_100));
    $high = new VEML7700Reading(10_000, 0, new VEML7700Configuration(VEML7700Gain::NORMAL, VEML7700IntegrationTime::MS_100));

    expect($low->uncorrected())->toEqualWithDelta(5_376.0, 0.001)
        ->and($low->lux)->toEqualWithDelta(6_786.449, 0.001)
        ->and($high->lux)->toEqualWithDelta(672.0, 0.001)
        ->and($high->saturated())->toBeFalse()
        ->and((new VEML7700Reading(65_535, 0, new VEML7700Configuration))->saturated())->toBeTrue();
});
