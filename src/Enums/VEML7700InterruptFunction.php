<?php

namespace DeptOfScrapyardRobotics\Sensors\VEML7700\Enums;

/** Which side of the window the light left on, backed by its flag's bit in ALS_INT. */
enum VEML7700InterruptFunction: int
{
    case BELOW = 15;
    case ABOVE = 14;

    /** The last part of its mail's name. */
    public function property(): string
    {
        return strtolower($this->name);
    }

    public function mask(): int
    {
        return 1 << $this->value;
    }
}
