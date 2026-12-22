<?php

namespace DeptOfScrapyardRobotics\Sensors\VEML7700\Enums;

/** How long the chip takes to have a result. */
enum VEML7700Timing
{
    /** After ALS_SD clears, before the first integration: the application note's 2.5 ms. */
    case POWER_ON;

    /** How often a wait for a result looks again. */
    case POLL;

    public function microseconds(): int
    {
        return match ($this) {
            self::POWER_ON => 2_500,
            self::POLL => 5_000,
        };
    }

    /**
     * From power-on to the first whole result. The chip's clock runs slow against its nominal times: on the bench
     * the first result came 1.11 integration times after power-on, at every setting. This allows 1.25.
     */
    public static function firstResultMicroseconds(VEML7700IntegrationTime $time): int
    {
        return self::POWER_ON->microseconds() + $time->milliseconds() * 1_250;
    }
}
