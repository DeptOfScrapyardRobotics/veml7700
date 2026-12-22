<?php

namespace DeptOfScrapyardRobotics\Sensors\VEML7700\Providers;

use DeptOfScrapyardRobotics\Sensors\VEML7700\VEML7700;
use Voyager\NutsAndBolts\ServiceProvider;

/**
 * The wiring config lives under the circuits tree: config('circuits.veml7700'), published to
 * config/circuits/veml7700.php, which the config loader keys the same way.
 */
class VEML7700ServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__, 2).'/config/veml7700.php', 'circuits.veml7700');
    }

    public function boot(): void
    {
        $this->publishes([
            dirname(__DIR__, 2).'/config/veml7700.php' => $this->app->configPath('circuits/veml7700.php'),
        ], 'veml7700-config');

        // With the GPIO catalog installed, the chip is conjurable by slug: app('circuit')->conjure('veml7700').
        if ($this->app->isBound('circuit')) {
            $this->app->make('circuit')->addCircuit('veml7700', VEML7700::class);
        }
    }
}
