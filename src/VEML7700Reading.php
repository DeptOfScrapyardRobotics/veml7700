<?php

namespace DeptOfScrapyardRobotics\Sensors\VEML7700;

use DeptOfScrapyardRobotics\Sensors\VEML7700\Breakouts\VEML7700Configuration;

/** One measurement: both channels in counts, the configuration they were taken with, and the light level in lux. */
final readonly class VEML7700Reading
{
    /**
     * The light level. At gain 1/8 and 1/4 it carries Vishay's correction, which matters above about 1000 lx and is
     * characterized up to about 100,000; at gain 1 and 2 it is the counts times the resolution.
     */
    public float $lux;

    /**
     * @param  int  $light  the ambient light channel, which follows the eye's response
     * @param  int  $white  the wideband white channel; the datasheet gives no lux scale for it
     */
    public function __construct(
        public int $light,
        public int $white,
        public VEML7700Configuration $configuration,
    ) {
        $lux = $this->uncorrected();

        $this->lux = $configuration->gain->corrected()
            ? (((6.0135e-13 * $lux - 9.3924e-9) * $lux + 8.1488e-5) * $lux + 1.0023) * $lux
            : $lux;
    }

    /** The counts times the resolution, with no correction. */
    public function uncorrected(): float
    {
        return $this->light * $this->configuration->resolution();
    }

    /** Whether the light channel is at its ceiling, so the real level is this or brighter. */
    public function saturated(): bool
    {
        return $this->light === 0xFFFF;
    }

    /** @return array{light: int, white: int, configuration: int} the counts, and the ALS_CONF word they were taken with */
    public function toArray(): array
    {
        return ['light' => $this->light, 'white' => $this->white, 'configuration' => $this->configuration->toByte()];
    }

    /** @param  array{light: int, white: int, configuration: int}  $data */
    public static function fromArray(array $data): self
    {
        return new self($data['light'], $data['white'], VEML7700Configuration::fromByte($data['configuration']));
    }
}
