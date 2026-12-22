<?php

namespace DeptOfScrapyardRobotics\Sensors\VEML7700\Breakouts;

use GeneralPurposeIO\IntegratedCircuits\DataRegister;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700PowerSavingMode;

/** POWER_SAVING (0x03), a 16-bit word. 15:3 reserved 0, 2:1 PSM, 0 PSM_EN. */
readonly class VEML7700PowerSaving extends DataRegister
{
    public function __construct(
        public bool $enabled = false,
        public VEML7700PowerSavingMode $mode = VEML7700PowerSavingMode::MODE_1,
    ) {}

    public function toBits(): string
    {
        return sprintf('0000000000000%02b%b', $this->mode->value, $this->enabled);
    }

    public static function fromByte(int $byte): static
    {
        return new static(($byte & 1) === 1, VEML7700PowerSavingMode::from($byte >> 1 & 0b11));
    }

    public static function none(): static
    {
        return new static;
    }
}
