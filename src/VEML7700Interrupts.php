<?php

namespace DeptOfScrapyardRobotics\Sensors\VEML7700;

use Closure;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700InterruptFunction;
use Voyager\Contracts\IOPools\Loop as LoopInterface;
use Voyager\Contracts\IOPools\LoopResources\Timer;

/**
 * Delivers the light leaving the watched window to handlers, and as mail on a loop.
 *
 * watch() sets the window. The chip raises a flag once each time the light leaves it, above or below, and not again
 * until a result has come back inside. It has no interrupt pin, so the flags are read: one check reads ALS_INT and
 * both channels in one transaction, which clears the flags, and dispatches each one set.
 *
 * poll() never waits and wait() blocks. attach() puts a timer on a loop that checks once per integration time, and
 * mails each event.
 */
final class VEML7700Interrupts
{
    /** @var array<int, list<Closure(VEML7700InterruptEvent): void>> by VEML7700InterruptFunction value */
    private array $handlers = [];

    private ?LoopInterface $loop = null;

    private ?Timer $sampler = null;

    /** Seconds between checks the loop was asked for, or null to follow the integration time. */
    private ?float $interval_s = null;

    /** Seconds between checks of the timer that runs, or null when none does. */
    private ?float $sampling_s = null;

    public function __construct(
        private readonly VEML7700 $chip,
        public readonly string $name,
    ) {}

    /** @param  Closure(VEML7700InterruptEvent): void  $handler */
    public function on(VEML7700InterruptFunction $function, Closure $handler): static
    {
        $this->handlers[$function->value][] = $handler;

        return $this;
    }

    /** Drops one handler, or every handler for the function when none is given. */
    public function off(VEML7700InterruptFunction $function, ?Closure $handler = null): static
    {
        $this->handlers[$function->value] = is_null($handler) ? [] : array_values(array_filter(
            $this->handlers[$function->value] ?? [],
            fn (Closure $registered): bool => $registered !== $handler,
        ));

        return $this;
    }

    /** @return list<Closure(VEML7700InterruptEvent): void> */
    public function handlers(VEML7700InterruptFunction $function): array
    {
        return $this->handlers[$function->value] ?? [];
    }

    /**
     * Checks once, dispatches what the flags report, never waits. Nothing is read from the bus while no window is
     * watched or the chip is shut down.
     *
     * @return list<VEML7700InterruptEvent>
     *
     * @throws VEML7700Exception when the chip does not answer
     */
    public function poll(): array
    {
        if (! $this->chip->watching()) {
            return [];
        }

        [$status, $reading] = $this->chip->flagsAndResult();
        $now = hrtime(true);
        $events = [];

        foreach ($status->functions() as $function) {
            $event = new VEML7700InterruptEvent($this->name, $function, $now, $reading);
            $events[] = $event;

            foreach ($this->handlers($function) as $handler) {
                $handler($event);
            }
        }

        return $events;
    }

    /**
     * Blocks until the light leaves the window or $timeout_ms passes, checking every $poll_interval_us.
     *
     * @return list<VEML7700InterruptEvent>
     *
     * @throws VEML7700Exception when the chip does not answer
     */
    public function wait(int $timeout_ms, int $poll_interval_us = 5_000): array
    {
        $deadline = hrtime(true) + $timeout_ms * 1_000_000;

        while (true) {
            if (($events = $this->poll()) !== []) {
                return $events;
            }

            $remaining_ns = $deadline - hrtime(true);

            if ($remaining_ns <= 0) {
                return [];
            }

            usleep((int) min($poll_interval_us, ceil($remaining_ns / 1_000)));
        }
    }

    /**
     * Puts the dispatcher on $loop: while a window is watched, a timer named <name>.sampler checks every $interval_s,
     * or once per integration time when none is given, following every change of settings. Handlers run when a check
     * finds a flag, and the loop mails each event. A first check runs at once.
     *
     * @throws VEML7700Exception when the chip does not answer the first check
     */
    public function attach(LoopInterface $loop, ?float $interval_s = null): static
    {
        $this->detach();
        [$this->loop, $this->interval_s] = [$loop, $interval_s];
        $this->settle();
        $this->check();

        return $this;
    }

    /** Takes the timer off the loop. */
    public function detach(): void
    {
        if (is_null($this->loop)) {
            return;
        }

        $this->drop();
        $this->loop = null;
    }

    /** The chip calls this when its settings change, so the timer follows the watch and the integration time. */
    public function rerouted(): void
    {
        $this->settle();
    }

    /** Seconds between the checks of the timer on the loop, or null when none runs. */
    public function samplingInterval(): ?float
    {
        return $this->sampling_s;
    }

    private function check(): void
    {
        foreach ($this->poll() as $event) {
            $this->loop->post($event);
        }
    }

    /** On a loop, a timer while a window is watched, at the interval asked for or the integration time; none otherwise. */
    private function settle(): void
    {
        if (is_null($this->loop)) {
            return;
        }

        $wanted = $this->chip->watching()
            ? $this->interval_s ?? $this->chip->configuration()->integration_time->milliseconds() / 1000
            : null;

        if ($wanted === $this->sampling_s) {
            return;
        }

        $this->drop();

        if (! is_null($wanted)) {
            $this->sampler = $this->loop->every($wanted, $this->check(...), "{$this->name}.sampler");
            $this->sampling_s = $wanted;
        }
    }

    private function drop(): void
    {
        $this->sampler?->cancel();
        $this->loop->forget("{$this->name}.sampler");
        [$this->sampler, $this->sampling_s] = [null, null];
    }
}
