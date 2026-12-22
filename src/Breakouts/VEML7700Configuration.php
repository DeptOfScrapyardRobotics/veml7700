<?php

namespace DeptOfScrapyardRobotics\Sensors\VEML7700\Breakouts;

use GeneralPurposeIO\IntegratedCircuits\DataRegister;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700Gain;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700IntegrationTime;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700Persistence;

/**
 * ALS_CONF (0x00), a 16-bit word. 15:13 reserved 0, 12:11 ALS_GAIN, 10 reserved 0, 9:6 ALS_IT, 5:4 ALS_PERS,
 * 3:2 reserved 0, 1 ALS_INT_EN, 0 ALS_SD. Power-on is 0x0001: shut down.
 */
readonly class VEML7700Configuration extends DataRegister
{
    public function __construct(
        public VEML7700Gain $gain = VEML7700Gain::EIGHTH,
        public VEML7700IntegrationTime $integration_time = VEML7700IntegrationTime::MS_100,
        public VEML7700Persistence $persistence = VEML7700Persistence::ONCE,
        public bool $interrupts = false,
        public bool $shut_down = false,
    ) {}

    public function toBits(): string
    {
        return sprintf('000%02b0%04b%02b00%b%b', $this->gain->value, $this->integration_time->value, $this->persistence->value, $this->interrupts, $this->shut_down);
    }

    public static function fromByte(int $byte): static
    {
        return new static(
            gain: VEML7700Gain::from($byte >> 11 & 0b11),
            integration_time: VEML7700IntegrationTime::from($byte >> 6 & 0b1111),
            persistence: VEML7700Persistence::from($byte >> 4 & 0b11),
            interrupts: ($byte >> 1 & 1) === 1,
            shut_down: ($byte & 1) === 1,
        );
    }

    /** All bits clear: gain 1, 100 ms, powered on. */
    public static function none(): static
    {
        return new static(gain: VEML7700Gain::NORMAL);
    }

    public function withSensitivity(VEML7700Gain $gain, VEML7700IntegrationTime $integration_time): static
    {
        return new static($gain, $integration_time, $this->persistence, $this->interrupts, $this->shut_down);
    }

    public function withInterrupts(bool $interrupts, VEML7700Persistence $persistence = VEML7700Persistence::ONCE): static
    {
        return new static($this->gain, $this->integration_time, $persistence, $interrupts, $this->shut_down);
    }

    public function withShutDown(bool $shut_down): static
    {
        return new static($this->gain, $this->integration_time, $this->persistence, $this->interrupts, $shut_down);
    }

    /**
     * Lux per count: 0.0042 at gain 2 and 800 ms, the datasheet's finest, doubling with each halving of either.
     */
    public function resolution(): float
    {
        return 0.0042 * (800 / $this->integration_time->milliseconds()) * (2 / $this->gain->multiplier());
    }
}
