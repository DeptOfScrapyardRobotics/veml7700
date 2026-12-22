<?php

use GeneralPurposeIO\IntegratedCircuits\CircuitRegistry;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Providers\VEML7700ServiceProvider;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Tests\Support\ConfigPathVessel;
use DeptOfScrapyardRobotics\Sensors\VEML7700\VEML7700;
use Voyager\Config\Repository;
use Voyager\NutsAndBolts\ServiceProvider;

it('registers the wiring config under the circuits tree, keeping what the app set', function (): void {
    $app = new ConfigPathVessel;
    $app->registerInstance('config', new Repository(['circuits' => ['veml7700' => ['default_config' => 'bench']]]));

    (new VEML7700ServiceProvider($app))->register();

    expect($app->make('config')->get('circuits.veml7700.default_config'))->toBe('bench')
        ->and($app->make('config')->get('circuits.veml7700.configs.i2c'))->toBe([
            'driver' => 'none', 'device' => '', 'slave' => 0x10, 'gain' => 0.125, 'integration_ms' => 100, 'power_saving_mode' => null,
        ]);
});

it('publishes the config into config/circuits under the veml7700-config tag', function (): void {
    $app = new ConfigPathVessel('/app/config');
    $app->registerInstance('config', new Repository);

    $provider = new VEML7700ServiceProvider($app);
    $provider->register();
    $provider->boot();

    expect(ServiceProvider::pathsToPublish(VEML7700ServiceProvider::class, 'veml7700-config'))
        ->toBe([dirname(__DIR__, 2).'/config/veml7700.php' => '/app/config/circuits/veml7700.php']);
});

it('adds the chip to the circuit catalog when one is bound, and boots without one', function (): void {
    $app = new ConfigPathVessel;
    $app->registerInstance('config', new Repository);
    $app->registerInstance('circuit', $catalog = new CircuitRegistry);
    $bare = new ConfigPathVessel;
    $bare->registerInstance('config', new Repository);

    foreach ([$app, $bare] as $vessel) {
        $provider = new VEML7700ServiceProvider($vessel);
        $provider->register();
        $provider->boot();
    }

    expect($catalog->listCircuits())->toBe(['veml7700' => VEML7700::class])
        ->and($bare->isBound('circuit'))->toBeFalse();
});
