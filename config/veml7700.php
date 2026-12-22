<?php

use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700I2CAddress;

/*
| conjure('veml7700') builds the sensor from default_config, or the config named.
| Each key is a parameter of VEML7700::i2c(). gain is 0.125, 0.25, 1 or 2;
| integration_ms is 25, 50, 100, 200, 400 or 800; power_saving_mode is 1 to 4,
| or null to measure without a rest.
*/
return [
    'default_config' => 'i2c',
    'configs' => [
        'i2c' => [
            'driver' => 'none',
            'device' => '',
            'slave' => VEML7700I2CAddress::FIXED->value,
            'gain' => 0.125,
            'integration_ms' => 100,
            'power_saving_mode' => null,
        ],
    ],
];
