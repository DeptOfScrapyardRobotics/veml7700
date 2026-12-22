<?php

namespace DeptOfScrapyardRobotics\Sensors\VEML7700\Tests\Support;

use GeneralPurposeIO\I2C\I2CConnectionDriver;
use GeneralPurposeIO\I2C\I2CConnectionFactory;

/** Hands out FakeVEML7700s and keeps each one, keyed device:address. */
final class FakeI2CConnectionDriver extends I2CConnectionDriver
{
    /** @var list<string|int> every bus connectTo() opened */
    public array $opened = [];

    /** @var array<string, FakeVEML7700> */
    public array $slaves = [];

    protected function newConnection(int|string $device): I2CConnectionFactory
    {
        $this->opened[] = $device;

        return new FakeI2CConnectionFactory($device, $this);
    }

    protected function getTransport(string|int $device, int $slave_address): FakeVEML7700
    {
        return $this->slaves["{$device}:{$slave_address}"] = new FakeVEML7700($slave_address);
    }

    protected function closeConnection(mixed $handle): void {}
}
