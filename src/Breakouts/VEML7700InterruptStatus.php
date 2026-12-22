<?php

namespace DeptOfScrapyardRobotics\Sensors\VEML7700\Breakouts;

use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700InterruptFunction;
use GeneralPurposeIO\IntegratedCircuits\DataRegister;

/**
 * ALS_INT (0x06), a 16-bit word. 15 int_th_low, 14 int_th_high, 13:0 reserved, which the chip does not hold at 0.
 * Reading it clears both flags, and so does shutting the chip down. The VEML7700 has no interrupt pin, so this is
 * where a crossing shows. A flag is raised once when the light leaves the window, and again only after a result has
 * come back inside it.
 */
readonly class VEML7700InterruptStatus extends DataRegister
{
    public function __construct(
        public bool $below = false,
        public bool $above = false,
    ) {}

    public function toBits(): string
    {
        return sprintf('%b%b00000000000000', $this->below, $this->above);
    }

    public static function fromByte(int $byte): static
    {
        return new static(($byte >> 15 & 1) === 1, ($byte >> 14 & 1) === 1);
    }

    public static function none(): static
    {
        return new static;
    }

    public function crossed(): bool
    {
        return $this->below || $this->above;
    }

    /**
     * The flags that are set, below first.
     *
     * @return list<VEML7700InterruptFunction>
     */
    public function functions(): array
    {
        return array_values(array_filter(
            VEML7700InterruptFunction::cases(),
            fn (VEML7700InterruptFunction $function): bool => $function === VEML7700InterruptFunction::BELOW ? $this->below : $this->above,
        ));
    }
}
