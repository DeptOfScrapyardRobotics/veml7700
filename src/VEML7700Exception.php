<?php

namespace DeptOfScrapyardRobotics\Sensors\VEML7700;

use GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException;
use Throwable;

class VEML7700Exception extends CircuitException
{
    public static function notConnected(string $driver, string|int $device): static
    {
        return new static("VEML7700 could not get an I2C connection from driver [{$driver}] on device [{$device}].");
    }

    public static function refused(string $what): static
    {
        return new static("VEML7700 {$what}: the bus did not take it. Check the sensor's power, wiring and address.");
    }

    public static function busCannotSend(string $bus, Throwable $previous): static
    {
        return new static("VEML7700 cannot talk on its bus [{$bus}]: {$previous->getMessage()}", previous: $previous);
    }

    public static function notConfigured(int $written, int $read): static
    {
        return new static(sprintf('The chip at the VEML7700 address did not keep its configuration: wrote 0x%04X, it reads 0x%04X.', $written, $read));
    }

    public static function shutDown(): static
    {
        return new static('VEML7700 is shut down and has no measurement coming: call boot() or wake() first.');
    }

    public static function unsupported(string $setting, int|float $value, string $choices): static
    {
        return new static("VEML7700 has no {$setting} of {$value}: use {$choices}.");
    }

    public static function thresholdOutOfRange(int $low, int $high): static
    {
        return new static("VEML7700 window [{$low}, {$high}] must run upward within 0 to 65535 counts.");
    }
}
