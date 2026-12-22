<?php

namespace DeptOfScrapyardRobotics\Sensors\VEML7700\Concerns;

use DeptOfScrapyardRobotics\Sensors\VEML7700\Breakouts\VEML7700Configuration;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Breakouts\VEML7700PowerSaving;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700Gain;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700I2CAddress;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700IntegrationTime;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700PowerSavingMode;
use DeptOfScrapyardRobotics\Sensors\VEML7700\VEML7700Exception;
use DeptOfScrapyardRobotics\Sensors\VEML7700\VEML7700Transport;
use Voyager\Vessel\ControlPanel;

/**
 * The i2c() factory the circuit catalog calls. Its parameters are the keys of a config/circuits/veml7700.php entry, so
 * app('circuit')->conjure('veml7700') builds a booted sensor from the app's config alone. A bus that is not connected
 * yet is connected here; one the app already connected is shared as it is.
 */
trait ConjuresVEML7700
{
    /**
     * @param  float  $gain  0.125, 0.25, 1 or 2
     * @param  int  $integration_ms  25, 50, 100, 200, 400 or 800
     * @param  int|null  $power_saving_mode  1 to 4, or null to measure without a rest
     */
    public static function i2c(
        string $driver,
        string|int $device,
        int $slave = VEML7700I2CAddress::FIXED->value,
        float $gain = 0.125,
        int $integration_ms = 100,
        ?int $power_saving_mode = null,
        bool $boot_now = true,
    ): static {
        $configuration = new VEML7700Configuration(
            VEML7700Gain::fromMultiplier($gain),
            VEML7700IntegrationTime::fromMilliseconds($integration_ms),
        );
        $power_saving = is_null($power_saving_mode) ? new VEML7700PowerSaving : new VEML7700PowerSaving(
            true,
            VEML7700PowerSavingMode::tryFrom($power_saving_mode - 1)
                ?? throw VEML7700Exception::unsupported('power saving mode', $power_saving_mode, '1, 2, 3 or 4'),
        );

        $bus = ControlPanel::getInstance()->make('gpio.i2c')->driver($driver);
        $i2c = $bus->device($device, $slave) ?? $bus->connectTo($device)->register()->device($device, $slave);

        if (is_null($i2c)) {
            throw VEML7700Exception::notConnected($driver, $device);
        }

        return new static(new VEML7700Transport($i2c), $configuration, $power_saving, $boot_now);
    }
}
