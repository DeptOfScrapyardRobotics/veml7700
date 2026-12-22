<?php

namespace DeptOfScrapyardRobotics\Sensors\VEML7700\Enums;

/** The VEML7700 has one fixed address. */
enum VEML7700I2CAddress: int
{
    case FIXED = 0x10;
}
