<?php

namespace DeptOfScrapyardRobotics\Sensors\VEML7700\Enums;

/** PSM, bits 2:1 of POWER_SAVING: how long the chip rests between two results, on top of the integration time. */
enum VEML7700PowerSavingMode: int
{
    case MODE_1 = 0b00;
    case MODE_2 = 0b01;
    case MODE_3 = 0b10;
    case MODE_4 = 0b11;

    public function restMilliseconds(): int
    {
        return 500 << $this->value;
    }
}
