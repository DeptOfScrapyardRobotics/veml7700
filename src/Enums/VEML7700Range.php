<?php

namespace DeptOfScrapyardRobotics\Sensors\VEML7700\Enums;

use DeptOfScrapyardRobotics\Sensors\VEML7700\Breakouts\VEML7700Configuration;

/**
 * The steps auto-ranging walks, least sensitive first, in the order of the application note's flow chart: from gain
 * 1/8 at 100 ms, gain goes up before integration time, and integration time comes down in bright light.
 */
enum VEML7700Range: int
{
    case EIGHTH_25MS = 0;
    case EIGHTH_50MS = 1;
    case EIGHTH_100MS = 2;
    case QUARTER_100MS = 3;
    case NORMAL_100MS = 4;
    case DOUBLE_100MS = 5;
    case DOUBLE_200MS = 6;
    case DOUBLE_400MS = 7;
    case DOUBLE_800MS = 8;

    public function gain(): VEML7700Gain
    {
        return match ($this) {
            self::EIGHTH_25MS, self::EIGHTH_50MS, self::EIGHTH_100MS => VEML7700Gain::EIGHTH,
            self::QUARTER_100MS => VEML7700Gain::QUARTER,
            self::NORMAL_100MS => VEML7700Gain::NORMAL,
            default => VEML7700Gain::DOUBLE,
        };
    }

    public function integrationTime(): VEML7700IntegrationTime
    {
        return match ($this) {
            self::EIGHTH_25MS => VEML7700IntegrationTime::MS_25,
            self::EIGHTH_50MS => VEML7700IntegrationTime::MS_50,
            self::DOUBLE_200MS => VEML7700IntegrationTime::MS_200,
            self::DOUBLE_400MS => VEML7700IntegrationTime::MS_400,
            self::DOUBLE_800MS => VEML7700IntegrationTime::MS_800,
            default => VEML7700IntegrationTime::MS_100,
        };
    }

    /** The step a configuration sits on, or null when it is not one of them. */
    public static function of(VEML7700Configuration $configuration): ?self
    {
        return array_find(self::cases(), fn (self $range): bool => $range->gain() === $configuration->gain
            && $range->integrationTime() === $configuration->integration_time);
    }

    /**
     * The step to read next after $counts on this one: a step up at 100 counts or fewer, a step down above 10,000,
     * and this one again in between or at either end. A sensor at its ceiling says nothing about how bright it is, so
     * one saturated on a sensitive step goes straight back to where the flow chart starts.
     */
    public function after(int $counts): self
    {
        return match (true) {
            $counts === 0xFFFF && $this->value > self::EIGHTH_100MS->value => self::EIGHTH_100MS,
            $counts > 10_000 => self::tryFrom($this->value - 1) ?? $this,
            $counts <= 100 => self::tryFrom($this->value + 1) ?? $this,
            default => $this,
        };
    }
}
