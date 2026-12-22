<?php

namespace DeptOfScrapyardRobotics\Sensors\VEML7700\Enums;

/** The chip's command codes. Each holds one 16-bit word, low byte first. */
enum VEML7700Register: int
{
    case ALS_CONF = 0x00;
    case ALS_WH = 0x01;
    case ALS_WL = 0x02;
    case POWER_SAVING = 0x03;
    case ALS = 0x04;
    case WHITE = 0x05;
    case ALS_INT = 0x06;
    case ID = 0x07;
}
