<?php

namespace DeptOfScrapyardRobotics\Sensors\VEML7700;

use GeneralPurposeIO\Contracts\IntegratedCircuits\Sensor;
use GeneralPurposeIO\IntegratedCircuits\Bootable;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Breakouts\VEML7700Configuration;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Breakouts\VEML7700InterruptStatus;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Breakouts\VEML7700PowerSaving;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Concerns\ConjuresVEML7700;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700InterruptFunction;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700Persistence;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700Range;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700Register;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700Timing;

/**
 * Vishay's VEML7700 ambient light sensor on I2C. Once booted it measures over and over on its own; measure() reads
 * the latest result, waiting only when none has finished since the last change of settings. collect() is the same
 * without the wait, for an event loop. measureRanged() and collectRanged() also pick the gain and integration time.
 *
 * Every change of settings restarts the chip. Changed while it runs, its next result mixes the two settings; restarted,
 * its first result is whole.
 *
 * watch() has the chip flag the light leaving a window; interrupts() delivers that to handlers, and as mail on an
 * event loop.
 */
class VEML7700 extends Bootable implements Sensor
{
    use ConjuresVEML7700;

    private VEML7700Configuration $configuration;

    /** hrtime() from which the data registers hold a result taken with $configuration. */
    private int $ready_at = 0;

    /**
     * The watched window as light levels, in lux before correction, so it can be written again in counts at another
     * sensitivity. INF is a high threshold at the top of the counts: no light is above it.
     *
     * @var array{float, float}|null
     */
    private ?array $window = null;

    private ?VEML7700Interrupts $interrupts = null;

    /**
     * @param  VEML7700Configuration  $boot_configuration  what boot writes to ALS_CONF
     * @param  VEML7700PowerSaving  $boot_power_saving  what boot writes to POWER_SAVING
     */
    public function __construct(
        protected readonly VEML7700Transport $transport,
        protected readonly VEML7700Configuration $boot_configuration = new VEML7700Configuration,
        protected readonly VEML7700PowerSaving $boot_power_saving = new VEML7700PowerSaving,
        bool $boot_now = false,
    ) {
        $this->configuration = $boot_configuration->withShutDown(true);

        parent::__construct($boot_now);
    }

    public function transport(): VEML7700Transport
    {
        return $this->transport;
    }

    /**
     * The latest result with the settings in force, waiting for the first one after a change.
     *
     * @throws VEML7700Exception when the chip is shut down or does not answer
     */
    public function measure(): VEML7700Reading
    {
        while (is_null($reading = $this->collect())) {
            usleep(max(1, intdiv($this->ready_at - hrtime(true), 1_000) + 1));
        }

        return $reading;
    }

    /**
     * The latest result, or null while the first one after a change of settings is still being taken.
     *
     * @throws VEML7700Exception when the chip is shut down or does not answer
     */
    public function collect(): ?VEML7700Reading
    {
        if ($this->configuration->shut_down) {
            throw VEML7700Exception::shutDown();
        }

        if (hrtime(true) < $this->ready_at) {
            return null;
        }

        [$light, $white] = $this->transport->reads(VEML7700Register::ALS, VEML7700Register::WHITE);

        return new VEML7700Reading($light, $white, $this->configuration);
    }

    /**
     * A reading at the sensitivity the light calls for: between 100 and 10,000 counts wherever the chip can manage it.
     * It starts from the settings in force, so one that already fits costs a single read. In the dark it settles at
     * gain 2 and 800 ms, a couple of seconds after starting from gain 1/8.
     *
     * @throws VEML7700Exception when the chip is shut down or does not answer
     */
    public function measureRanged(): VEML7700Reading
    {
        while (is_null($reading = $this->collectRanged())) {
            usleep(VEML7700Timing::POLL->microseconds());
        }

        return $reading;
    }

    /**
     * One turn of measureRanged(): null while a result is being taken, or when the last one asked for other settings,
     * which are then in force.
     *
     * @throws VEML7700Exception when the chip is shut down or does not answer
     */
    public function collectRanged(): ?VEML7700Reading
    {
        if (is_null($reading = $this->collect())) {
            return null;
        }

        $range = VEML7700Range::of($this->configuration);
        $next = is_null($range) ? VEML7700Range::EIGHTH_100MS : $range->after($reading->light);

        if ($next === $range) {
            return $reading;
        }

        $this->configure($this->configuration->withSensitivity($next->gain(), $next->integrationTime()));

        return null;
    }

    /**
     * Shuts the chip down, writes the configuration and starts it again, unless the configuration keeps it shut down.
     * A watched window is written again in counts at the new sensitivity, so it keeps the light levels it was set
     * at; a configuration with interrupts off stops the watch.
     *
     * @throws VEML7700Exception when the chip does not answer
     */
    public function configure(VEML7700Configuration $configuration): void
    {
        if (! $configuration->interrupts) {
            $this->window = null;
        }

        $this->restart($configuration, is_null($this->window) ? [] : $this->thresholds($configuration));
    }

    /** What the driver last wrote to ALS_CONF. */
    public function configuration(): VEML7700Configuration
    {
        return $this->configuration;
    }

    /**
     * Rests the chip between results to save power. Each reading is then up to the mode's rest time older.
     *
     * @throws VEML7700Exception when the chip does not answer
     */
    public function setPowerSaving(VEML7700PowerSaving $power_saving): void
    {
        $this->restart($this->configuration, [[VEML7700Register::POWER_SAVING, $power_saving->toByte()]]);
    }

    public function powerSaving(): VEML7700PowerSaving
    {
        return VEML7700PowerSaving::fromByte($this->transport->read(VEML7700Register::POWER_SAVING));
    }

    /**
     * Has the chip flag the light leaving a window, given in counts at the settings in force. The flag is raised once
     * per excursion, after $persistence results in a row outside, and at once if the light is outside already. When
     * the sensitivity changes, by configure() or by ranging, the window is written again so it keeps the same light
     * levels; a high threshold of 65535 stays at the top.
     *
     * @throws VEML7700Exception when the window runs downward or leaves 0 to 65535, or the chip does not answer
     */
    public function watch(int $low, int $high, VEML7700Persistence $persistence = VEML7700Persistence::ONCE): void
    {
        if ($low < 0 || $high > 0xFFFF || $low > $high) {
            throw VEML7700Exception::thresholdOutOfRange($low, $high);
        }

        $resolution = $this->configuration->resolution();
        $this->window = [$low * $resolution, $high === 0xFFFF ? INF : $high * $resolution];
        $configuration = $this->configuration->withInterrupts(true, $persistence);

        $this->restart($configuration, $this->thresholds($configuration));
    }

    /** @throws VEML7700Exception when the chip does not answer */
    public function unwatch(): void
    {
        $this->configure($this->configuration->withInterrupts(false));
    }

    /** Whether a window is watched and the chip is measuring against it. */
    public function watching(): bool
    {
        return $this->configuration->interrupts && ! $this->configuration->shut_down;
    }

    /**
     * The watched window in counts at the settings in force, low then high, or null when none is watched.
     *
     * @return array{int, int}|null
     */
    public function window(): ?array
    {
        if (is_null($this->window)) {
            return null;
        }

        [[, $high], [, $low]] = $this->thresholds($this->configuration);

        return [$low, $high];
    }

    /**
     * ALS_INT and both channels from one transaction: the flags, which the read clears, and the latest result.
     *
     * @return array{VEML7700InterruptStatus, VEML7700Reading}
     *
     * @throws VEML7700Exception when the chip does not answer
     */
    public function flagsAndResult(): array
    {
        [$flags, $light, $white] = $this->transport->reads(VEML7700Register::ALS_INT, VEML7700Register::ALS, VEML7700Register::WHITE);

        return [VEML7700InterruptStatus::fromByte($flags), new VEML7700Reading($light, $white, $this->configuration)];
    }

    /** The chip's interrupt dispatcher. $name keys its mail and its timer on a loop; veml7700 when not given. */
    public function interrupts(?string $name = null): VEML7700Interrupts
    {
        $this->interrupts ??= new VEML7700Interrupts($this, $name ?? 'veml7700');

        return $this->interrupts;
    }

    /** Which side of the window results have crossed since this was last read. Reading clears it. */
    public function interruptStatus(): VEML7700InterruptStatus
    {
        return VEML7700InterruptStatus::fromByte($this->transport->read(VEML7700Register::ALS_INT));
    }

    /** The ID register. Its low byte is 0x81 on a VEML7700. */
    public function identity(): int
    {
        return $this->transport->read(VEML7700Register::ID);
    }

    /** Stops measuring; the settings stay in the chip. */
    public function shutdown(): void
    {
        $this->configure($this->configuration->withShutDown(true));
    }

    /** Starts measuring again with the settings shutdown() left. */
    public function wake(): void
    {
        $this->configure($this->configuration->withShutDown(false));
    }

    /** Takes the dispatcher off its loop. The bus connection belongs to its driver and stays open. */
    public function close(): void
    {
        $this->interrupts?->detach();
        $this->transport->close();
    }

    /**
     * Writes the settings, clears any window an earlier run left, and reads ALS_CONF back.
     *
     * @throws VEML7700Exception when the chip is missing, or what answers does not keep the configuration
     */
    protected function _boot(): void
    {
        $this->restart($this->boot_configuration, [
            [VEML7700Register::ALS_WH, 0],
            [VEML7700Register::ALS_WL, 0],
            [VEML7700Register::POWER_SAVING, $this->boot_power_saving->toByte()],
        ]);

        $written = $this->configuration->toByte();

        if (($read = $this->transport->read(VEML7700Register::ALS_CONF)) !== $written) {
            throw VEML7700Exception::notConfigured($written, $read);
        }
    }

    /**
     * Shut down, the other registers, then the configuration: one transaction.
     *
     * @param  list<array{VEML7700Register, int}>  $words
     */
    private function restart(VEML7700Configuration $configuration, array $words = []): void
    {
        $this->transport->writes([
            [VEML7700Register::ALS_CONF, $configuration->withShutDown(true)->toByte()],
            ...$words,
            ...($configuration->shut_down ? [] : [[VEML7700Register::ALS_CONF, $configuration->toByte()]]),
        ]);

        $this->configuration = $configuration;
        $this->ready_at = hrtime(true) + VEML7700Timing::firstResultMicroseconds($configuration->integration_time) * 1_000;
        $this->interrupts?->rerouted();
    }

    /**
     * The watched window's two registers in counts at $configuration's sensitivity, high then low as the chip lists
     * them. A level past the top of the counts is held at 65535.
     *
     * @return list<array{VEML7700Register, int}>
     */
    private function thresholds(VEML7700Configuration $configuration): array
    {
        $counts = fn (float $lux): int => is_infinite($lux) ? 0xFFFF : min(0xFFFF, (int) round($lux / $configuration->resolution()));

        return [
            [VEML7700Register::ALS_WH, $counts($this->window[1])],
            [VEML7700Register::ALS_WL, $counts($this->window[0])],
        ];
    }
}
