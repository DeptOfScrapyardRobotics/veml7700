<?php

namespace DeptOfScrapyardRobotics\Sensors\VEML7700\Enums;

/** ALS_PERS, bits 5:4 of ALS_CONF: how many results in a row must be outside the window before a flag is raised. */
enum VEML7700Persistence: int
{
    case ONCE = 0b00;
    case TWICE = 0b01;
    case FOUR_TIMES = 0b10;
    case EIGHT_TIMES = 0b11;
}
