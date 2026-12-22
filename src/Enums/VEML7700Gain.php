<?php

namespace DeptOfScrapyardRobotics\Sensors\VEML7700\Enums;

use DeptOfScrapyardRobotics\Sensors\VEML7700\VEML7700Exception;

/** ALS_GAIN, bits 12:11 of ALS_CONF. */
enum VEML7700Gain: int
{
    case NORMAL = 0b00;
    case DOUBLE = 0b01;
    case EIGHTH = 0b10;
    case QUARTER = 0b11;

    public function multiplier(): float
    {
        return match ($this) {
            self::NORMAL => 1.0,
            self::DOUBLE => 2.0,
            self::EIGHTH => 0.125,
            self::QUARTER => 0.25,
        };
    }

    /**
     * Whether readings at this gain take Vishay's correction for bright light. The application note gives the formula
     * for the two low gains.
     */
    public function corrected(): bool
    {
        return $this === self::EIGHTH || $this === self::QUARTER;
    }

    /** @throws VEML7700Exception when the chip has no such gain */
    public static function fromMultiplier(float $multiplier): self
    {
        return array_find(self::cases(), fn (self $gain): bool => $gain->multiplier() === $multiplier)
            ?? throw VEML7700Exception::unsupported('gain', $multiplier, '0.125, 0.25, 1 or 2');
    }
}
