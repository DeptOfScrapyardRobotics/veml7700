<?php

use DeptOfScrapyardRobotics\Sensors\VEML7700\Breakouts\VEML7700Configuration;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Breakouts\VEML7700InterruptStatus;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Breakouts\VEML7700PowerSaving;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700Gain;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700IntegrationTime;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700Persistence;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700PowerSavingMode;
use DeptOfScrapyardRobotics\Sensors\VEML7700\VEML7700Exception;

it('puts each configuration field in its bits and reads it back', function (VEML7700Configuration $configuration, int $word): void {
    expect($configuration->toByte())->toBe($word)
        ->and(VEML7700Configuration::fromByte($word))->toEqual($configuration);
})->with([
    'none' => [VEML7700Configuration::none(), 0x0000],
    'power-on' => [new VEML7700Configuration(VEML7700Gain::NORMAL, shut_down: true), 0x0001],
    'gain 1/8' => [new VEML7700Configuration, 0x1000],
    'gain 1/4, 25 ms' => [new VEML7700Configuration(VEML7700Gain::QUARTER, VEML7700IntegrationTime::MS_25), 0x1B00],
    'gain 2, 800 ms' => [new VEML7700Configuration(VEML7700Gain::DOUBLE, VEML7700IntegrationTime::MS_800), 0x08C0],
    'interrupts after 8' => [new VEML7700Configuration(VEML7700Gain::NORMAL, persistence: VEML7700Persistence::EIGHT_TIMES, interrupts: true), 0x0032],
]);

it('gives every resolution in the application note', function (VEML7700Gain $gain, VEML7700IntegrationTime $time, float $resolution): void {
    expect((new VEML7700Configuration($gain, $time))->resolution())->toEqualWithDelta($resolution, 1e-9);
})->with([
    [VEML7700Gain::DOUBLE, VEML7700IntegrationTime::MS_800, 0.0042],
    [VEML7700Gain::NORMAL, VEML7700IntegrationTime::MS_800, 0.0084],
    [VEML7700Gain::QUARTER, VEML7700IntegrationTime::MS_800, 0.0336],
    [VEML7700Gain::EIGHTH, VEML7700IntegrationTime::MS_800, 0.0672],
    [VEML7700Gain::DOUBLE, VEML7700IntegrationTime::MS_25, 0.1344],
    [VEML7700Gain::NORMAL, VEML7700IntegrationTime::MS_25, 0.2688],
    [VEML7700Gain::QUARTER, VEML7700IntegrationTime::MS_25, 1.0752],
    [VEML7700Gain::EIGHTH, VEML7700IntegrationTime::MS_25, 2.1504],
]);

it('carries the power saving mode and its rest', function (): void {
    expect((new VEML7700PowerSaving(true, VEML7700PowerSavingMode::MODE_4))->toByte())->toBe(0x07)
        ->and(VEML7700PowerSaving::fromByte(0x07)->mode)->toBe(VEML7700PowerSavingMode::MODE_4)
        ->and(VEML7700PowerSaving::none()->toByte())->toBe(0)
        ->and(array_map(fn (VEML7700PowerSavingMode $mode): int => $mode->restMilliseconds(), VEML7700PowerSavingMode::cases()))
        ->toBe([500, 1_000, 2_000, 4_000]);
});

it('reads the two crossing flags past the reserved bits', function (): void {
    expect(VEML7700InterruptStatus::fromByte(0x7E14))->toEqual(new VEML7700InterruptStatus(above: true))
        ->and(VEML7700InterruptStatus::fromByte(0xBE14))->toEqual(new VEML7700InterruptStatus(below: true))
        ->and(VEML7700InterruptStatus::fromByte(0x3E14)->crossed())->toBeFalse()
        ->and(VEML7700InterruptStatus::fromByte(0xC000)->toByte())->toBe(0xC000);
});

it('takes gains and integration times by value, and refuses the ones the chip lacks', function (): void {
    expect(VEML7700Gain::fromMultiplier(0.125))->toBe(VEML7700Gain::EIGHTH)
        ->and(VEML7700IntegrationTime::fromMilliseconds(800))->toBe(VEML7700IntegrationTime::MS_800)
        ->and(fn () => VEML7700Gain::fromMultiplier(3))->toThrow(VEML7700Exception::class, 'no gain of 3')
        ->and(fn () => VEML7700IntegrationTime::fromMilliseconds(75))->toThrow(VEML7700Exception::class, 'no integration time in ms of 75');
});
