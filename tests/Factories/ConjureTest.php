<?php

use DeptOfScrapyardRobotics\Sensors\VEML7700\Providers\VEML7700ServiceProvider;
use DeptOfScrapyardRobotics\Sensors\VEML7700\VEML7700;
use DeptOfScrapyardRobotics\Sensors\VEML7700\VEML7700Exception;

/** The provider's config with the app's i2c entry over it, and the provider booted onto the bench's catalog. */
function conjureBench(array $i2c = []): array
{
    $bench = fakeBench(['circuits' => ['veml7700' => ['configs' => ['i2c' => ['driver' => 'fake', 'device' => 1, ...$i2c]]]]]);
    $provider = new VEML7700ServiceProvider($bench['app']);
    $provider->register();
    $provider->boot();

    return $bench;
}

it('conjures a booted sensor from config, connecting the bus', function (): void {
    $bench = conjureBench();

    $veml = $bench['app']->make('circuit')->conjure('veml7700');

    expect($veml)->toBeInstanceOf(VEML7700::class)
        ->and($veml->hasBooted())->toBeTrue()
        ->and($bench['i2c']->opened)->toBe([1])
        ->and($bench['i2c']->slaves['1:16']->registers[0])->toBe(0x1000);
});

it('takes the settings the config names', function (): void {
    $bench = conjureBench(['gain' => 2, 'integration_ms' => 400, 'power_saving_mode' => 2]);

    $bench['app']->make('circuit')->conjure('veml7700');

    expect($bench['i2c']->slaves['1:16']->registers[0])->toBe(0x0880)
        ->and($bench['i2c']->slaves['1:16']->registers[3])->toBe(0x0003);
});

it('refuses settings the chip lacks before it touches the bus', function (array $i2c): void {
    $bench = conjureBench($i2c);

    expect(fn () => $bench['app']->make('circuit')->conjure('veml7700'))->toThrow(VEML7700Exception::class, 'VEML7700 has no')
        ->and($bench['i2c']->opened)->toBe([]);
})->with([[['gain' => 8]], [['integration_ms' => 75]], [['power_saving_mode' => 5]]]);

it('shares a bus the app already connected', function (): void {
    $bench = conjureBench();
    $bench['app']->make('gpio.i2c')->driver('fake')->connectTo(1)->register();

    $bench['app']->make('circuit')->conjure('veml7700');

    expect($bench['i2c']->opened)->toBe([1]);
});

it('leaves a conjured sensor unbooted when the config says so', function (): void {
    $bench = conjureBench(['boot_now' => false]);

    $veml = $bench['app']->make('circuit')->conjure('veml7700');

    expect($veml->hasBooted())->toBeFalse()
        ->and($bench['i2c']->slaves['1:16']->transactions)->toBe([]);
});
