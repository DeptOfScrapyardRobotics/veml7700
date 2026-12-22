<?php

namespace DeptOfScrapyardRobotics\Sensors\VEML7700;

use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700InterruptFunction;
use Voyager\Contracts\Signals\NamedSignal;

/**
 * The light leaving the watched window, mailed as <source>.<function>: veml7700.above. The chip has no interrupt pin,
 * so $timestamp_ns is hrtime(true) when its flags were read, and $reading the latest result, read with them.
 */
final readonly class VEML7700InterruptEvent implements NamedSignal
{
    public function __construct(
        public string $source,
        public VEML7700InterruptFunction $function,
        public int|float $timestamp_ns,
        public VEML7700Reading $reading,
    ) {}

    public function name(): string
    {
        return "{$this->source}.{$this->function->property()}";
    }

    public function uuid(): string
    {
        $timestamp = is_float($this->timestamp_ns) ? sprintf('%.0f', $this->timestamp_ns) : $this->timestamp_ns;

        return "{$this->name()}.{$timestamp}";
    }

    public function toData(): array
    {
        return [
            'source' => $this->source,
            'function' => $this->function->value,
            'timestamp_ns' => $this->timestamp_ns,
            'reading' => $this->reading->toArray(),
        ];
    }

    public static function fromData(array $data): static
    {
        return new static(
            $data['source'],
            VEML7700InterruptFunction::from($data['function']),
            $data['timestamp_ns'],
            VEML7700Reading::fromArray($data['reading']),
        );
    }
}
