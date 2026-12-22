<?php

/*
| Proven against FakeVEML7700, which answers as the chip on fnk did. Nothing
| here touches a bus.
*/

use GeneralPurposeIO\I2C\I2CConnectionManager;
use GeneralPurposeIO\IntegratedCircuits\CircuitRegistry;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Breakouts\VEML7700Configuration;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700Gain;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700IntegrationTime;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Tests\Support\ConfigPathVessel;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Tests\Support\FakeI2CConnectionDriver;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Tests\Support\FakeVEML7700;
use DeptOfScrapyardRobotics\Sensors\VEML7700\VEML7700;
use DeptOfScrapyardRobotics\Sensors\VEML7700\VEML7700Transport;
use Voyager\Config\Repository;
use Voyager\Contracts\IOPools\Loop as LoopInterface;
use Voyager\Contracts\IOPools\LoopResources\Deadlined;
use Voyager\Contracts\IOPools\MailHandler;
use Voyager\IOPools\EventLoop;
use Voyager\IOPools\LoopWaiter;
use Voyager\IOPools\PromiseEngines\GuzzlePromiseEngine;
use Voyager\IOPools\ResourceRegistry;
use Voyager\IOPools\Waiter\StreamSelectWaiterBackend;
use Voyager\Vessel\ControlPanel;

/*
| A Venusian app's core defines config() over the container's config repository;
| CircuitRegistry::conjure() calls it. A package suite has no core, so this
| stands in for it the same way.
*/
if (! function_exists('config')) {
    function config(array|string|null $key = null, mixed $default = null): mixed
    {
        $config = ControlPanel::getInstance()->make('config');

        return match (true) {
            is_null($key) => $config,
            is_array($key) => $config->set($key),
            default => $config->get($key, $default),
        };
    }
}

/**
 * The shared container as an app sets it up: config, the circuit catalog, and the I2C manager with a 'fake' driver.
 *
 * @return array{i2c: FakeI2CConnectionDriver, app: ConfigPathVessel}
 */
function fakeBench(array $config = []): array
{
    $app = new ConfigPathVessel;
    $app->registerInstance('config', new Repository($config));
    $app->registerInstance('circuit', new CircuitRegistry);
    ControlPanel::setInstance($app);

    $bench = ['i2c' => new FakeI2CConnectionDriver, 'app' => $app];
    $app->registerInstance('gpio.i2c', (new I2CConnectionManager($app))->extend('fake', fn () => $bench['i2c']));

    return $bench;
}

/** The quickest configuration the chip has, so a test waits 34 ms for a first result. */
function quick(VEML7700Gain $gain = VEML7700Gain::EIGHTH): VEML7700Configuration
{
    return new VEML7700Configuration($gain, VEML7700IntegrationTime::MS_25);
}

/**
 * A booted sensor over a FakeVEML7700 set up by $setup.
 *
 * @return array{VEML7700, FakeVEML7700}
 */
function sensor(?Closure $setup = null, ?VEML7700Configuration $configuration = null): array
{
    $chip = new FakeVEML7700;
    $setup?->__invoke($chip);

    return [new VEML7700(new VEML7700Transport($chip), $configuration ?? quick(), boot_now: true), $chip];
}

/**
 * A loop on the select backend, the way IOPools builds one, whose mail lands in $mail. The first delivery stops it:
 * a test waits on its mail, not on a moment. Five seconds with no mail stop it too, and the test then fails on the
 * mail it expected.
 *
 * @param  list<object>  $mail
 */
function testLoop(array &$mail): EventLoop
{
    $registry = new ResourceRegistry;
    $handler = new class($mail) implements MailHandler
    {
        public function __construct(private array &$mail) {}

        public function handOff(array $mail, LoopInterface $loop): void
        {
            array_push($this->mail, ...$mail);
            $loop->stop();
        }
    };

    $loop = new EventLoop($registry, new LoopWaiter($registry, new StreamSelectWaiterBackend, 1_000_000), new GuzzlePromiseEngine, $handler);
    loopGuard($loop, $loop->at(5.0, fn () => $loop->stop()));

    return $loop;
}

/** The timer that stops a test loop after five seconds with no mail. Given one, it is kept for that loop. */
function loopGuard(EventLoop $loop, ?Deadlined $guard = null): ?Deadlined
{
    static $guards = new WeakMap;

    if (! is_null($guard)) {
        $guards[$loop] = $guard;
    }

    return $guards[$loop] ?? null;
}

/**
 * Whether the loop holds a timer besides its guard: a sampler. With none, the guard is the soonest thing due; a
 * sampler comes due sooner. No clock is read.
 */
function samplerDue(EventLoop $loop): bool
{
    return $loop->registry->soonestDue() !== loopGuard($loop)->dueAt();
}

pest()->afterEach(function (): void {
    ControlPanel::setInstance(null);
})->in(__DIR__);
