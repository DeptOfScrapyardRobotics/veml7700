# veml7700

[![Latest Version on Packagist](https://img.shields.io/packagist/v/dept-of-scrapyard-robotics/veml7700.svg)](https://packagist.org/packages/dept-of-scrapyard-robotics/veml7700)
[![License](https://img.shields.io/packagist/l/dept-of-scrapyard-robotics/veml7700.svg)](LICENSE)

Read the Vishay VEML7700 ambient light sensor from PHP over I2C, using the ScrapyardIO GPIO framework.

Describe the wiring in a config file, ask the circuit catalog for the sensor, and call `measureRanged()` for lux. The driver picks the gain and integration time the light calls for, or uses the ones you set. Give it a window to watch and it tells your handlers, or mails your event loop, when the light leaves it.

## Requirements

- PHP 8.4, 8.5 or 8.6, thread-safe or not (8.4.27 or 8.5.12 at least, the framework's floor)
- A Venusian 0.12 application with the `scrapyard-io/framework` 0.12 components (`gpio/i2c`, `gpio/integrated-circuits`)
- An adapter for your hardware:
  - `microscrap/scrapyard-linux` (driver `native`) for a Raspberry Pi or other Linux board
  - `microscrap/scrapyard-ftdi` (driver `ftdi`) for FTDI boards such as the FT232H

## Installation

```bash
composer require dept-of-scrapyard-robotics/veml7700
php computer vendor:publish --tag=veml7700-config
```

The service provider is discovered automatically. It merges a wiring config under `circuits.veml7700` and registers the chip with the circuit catalog. Publishing writes `config/circuits/veml7700.php`, with `driver => 'none'` until you fill in your bench.

## Quick start

A VEML7700 on a Raspberry Pi's I2C bus 1:

```php
// config/circuits/veml7700.php
return [
    'default_config' => 'i2c',
    'configs' => [
        'i2c' => [
            'driver' => 'native',
            'device' => 1,
            'slave' => 0x10,
            'gain' => 0.125,
            'integration_ms' => 100,
            'power_saving_mode' => null,
        ],
    ],
];
```

```php
$veml = app('circuit')->conjure('veml7700');   // connected, configured and measuring

$reading = $veml->measureRanged();
$reading->lux;      // 156.6
$reading->light;    // 287, the ambient light channel in counts
$reading->white;    // 363, the white channel in counts
```

## Measuring

The chip measures over and over on its own.

- `measure()` returns the latest result with the settings in force. It waits only for the first one after a change, about 1.25 integration times; after that it is one bus read.
- `measureRanged()` steps the gain and integration time until the light channel reads between 100 and 10,000 counts, following Vishay's flow chart. It starts from the settings in force, so in steady light it costs one read. In the dark it ends at gain 2 and 800 ms, a couple of seconds after starting from gain 1/8.

`$reading->configuration` holds the gain and integration time a reading was taken with. `saturated()` says the light channel was at its ceiling.

### In an event loop

`collect()` and `collectRanged()` never wait. They return `null` while a result is still being taken:

```php
$loop->every(0.05, function () use ($veml): void {
    if (! is_null($reading = $veml->collectRanged())) {
        // use $reading->lux
    }
}, 'veml7700');
```

## Settings

```php
$veml->configure(new VEML7700Configuration(VEML7700Gain::DOUBLE, VEML7700IntegrationTime::MS_400));
```

| Gain | lx per count at 800 ms | Brightest at 25 ms |
|---|---|---|
| 2 | 0.0042 | 8,808 lx |
| 1 | 0.0084 | 17,616 lx |
| 1/4 | 0.0336 | 70,463 lx |
| 1/8 | 0.0672 | 140,926 lx |

Halving the integration time doubles both. The right-hand column is before correction.

At gain 1/8 and 1/4, `lux` carries Vishay's correction for bright light, characterized to about 100,000 lx; `uncorrected()` gives the plain product. The gains of a real chip are not perfectly matched: ours reads about 11 % higher at the two low gains than at the two high ones, so a ranged reading can step by that much when the gain changes.

`setPowerSaving()` rests the chip 0.5, 1, 2 or 4 seconds between results. `shutdown()` stops it and `wake()` starts it again.

## Watching a window

```php
$veml->watch(100, 5_000);    // in counts at the settings in force
```

The chip raises a flag once each time the light leaves the window, above or below, and not again until the light has come back inside. A light that is already outside when you call `watch()` raises it straight away. `watch()` takes a persistence, the results in a row that must be outside; `unwatch()` stops it.

`$veml->interrupts()` delivers the flags. Each event carries the latest reading:

```php
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700InterruptFunction;
use DeptOfScrapyardRobotics\Sensors\VEML7700\VEML7700InterruptEvent;

$veml->interrupts()->on(VEML7700InterruptFunction::ABOVE, function (VEML7700InterruptEvent $event): void {
    $event->reading->lux;    // 412.8
});

$veml->interrupts()->poll();        // checks once, never waits
$veml->interrupts()->wait(1_000);   // blocks for up to a second
```

The VEML7700 has no interrupt pin, so each check is one bus read.

The window keeps its light levels when the sensitivity changes. `configure()` and `measureRanged()` write it again in counts at the new gain and integration time, so you can range and watch together. A high threshold of 65535 stays at the top.

### On an event loop

```php
$veml->interrupts('room')->attach($loop);
```

A timer then checks once per integration time while a window is watched, and each crossing is mailed as a `VEML7700InterruptEvent` named `room.above` or `room.below`; handlers still run. `attach()` takes another interval as its second argument.

`interruptStatus()` reads the two flags directly, which also clears them.

## Errors

Everything throws `VEML7700Exception`, which descends from `GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException`:

- a read or write the chip does not answer: check its power, wiring and address
- a chip that does not keep its configuration at boot
- measuring while it is shut down
- a gain, integration time, power saving mode or window it does not have

## Upgrading from 0.4

0.4 was published as `dept-of-scrapyard-robotics/veml7000`. The chip is the VEML7700, and the package, namespace and classes are now named for it.

| 0.4 | 0.12 |
|---|---|
| `VEML7000::connection('native')->i2c(1, 0x10)->create()` | `conjure('veml7700')`, or `VEML7700::i2c('native', 1)` |
| `$sensor->lux`, `->light`, `->white` | `measure()`, which returns them together |
| `$sensor->autolux` | `measureRanged()->lux` |
| `$sensor->light_gain = …`, `->light_integration_time = …` | `configure(new VEML7700Configuration(…))` |
| `$sensor->light_high_threshold`, `->light_low_threshold`, `->light_interrupt` | `watch($low, $high)`, `unwatch()` |
| `$sensor->light_psm`, `->light_psm_en`, `->psm_value` | `setPowerSaving(new VEML7700PowerSaving(…))` |
| `$sensor->light_shutdown` | `shutdown()`, `wake()` |

Lux values change for any setting but gain 1 at 100 ms: 0.4 wrote the others to the wrong bits of the chip's configuration, and had the 1/8 and 1/4 multipliers exchanged.

## Testing

```bash
composer install
vendor/bin/pest
```

The suite runs against a fake chip that answers as the one on our bench does, so it needs no hardware.

## Security

See [SECURITY.md](SECURITY.md) for the support policy and how to report a vulnerability.

## License

MIT. See [LICENSE](LICENSE).
