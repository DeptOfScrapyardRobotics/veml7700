<?php

namespace DeptOfScrapyardRobotics\Sensors\VEML7700\Enums;

use DeptOfScrapyardRobotics\Sensors\VEML7700\VEML7700Exception;

/** ALS_IT, bits 9:6 of ALS_CONF: how long the chip gathers light for one result. */
enum VEML7700IntegrationTime: int
{
    case MS_25 = 0b1100;
    case MS_50 = 0b1000;
    case MS_100 = 0b0000;
    case MS_200 = 0b0001;
    case MS_400 = 0b0010;
    case MS_800 = 0b0011;

    public function milliseconds(): int
    {
        return match ($this) {
            self::MS_25 => 25,
            self::MS_50 => 50,
            self::MS_100 => 100,
            self::MS_200 => 200,
            self::MS_400 => 400,
            self::MS_800 => 800,
        };
    }

    /** @throws VEML7700Exception when the chip has no such integration time */
    public static function fromMilliseconds(int $milliseconds): self
    {
        return array_find(self::cases(), fn (self $time): bool => $time->milliseconds() === $milliseconds)
            ?? throw VEML7700Exception::unsupported('integration time in ms', $milliseconds, '25, 50, 100, 200, 400 or 800');
    }
}
