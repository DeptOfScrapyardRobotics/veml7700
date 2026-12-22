# Agent guidelines — dept-of-scrapyard-robotics/veml7700

## Knowledge Bundle (OKF)

This package ships an Open Knowledge Format bundle at [`.okf/`](.okf/) (excluded from the Composer dist via `.gitattributes` `export-ignore`). Before changing code or advising on this package: read [`.okf/index.md`](.okf/index.md) first, open only the concepts the task needs, prefer `status: stable` over `draft`. When you learn something durable, update the affected concept(s), bump `generated.at`, and append [`.okf/log.md`](.okf/log.md); new or changed concepts stay `status: draft` until a human verifies them. The bundle documents the package, never a session.

Do **not** create `.okf` folders under `src/*` — knowledge for this package lives at the package root only. Catalog, transport and adapter semantics belong to `scrapyard-io/framework`'s bundle, point there, do not restate them here.

## Where this package sits

`ext-posi` / `ext-ftdi` → `microscrap/scrapyard-*` → `scrapyard-io/framework` (protocol managers, transports, transactions, the circuit catalog) → **`dept-of-scrapyard-robotics/veml7700`** (sensor driver) → apps.

## Package rules (quick) — 0.12.x

- Composer: `dept-of-scrapyard-robotics/veml7700` **0.12.0**. PHP `~8.4.27||^8.5.12`. Namespace `DeptOfScrapyardRobotics\Sensors\VEML7700\` → `src/`.
- **Requires split components only**: `gpio/contracts`, `gpio/integrated-circuits`, `gpio/nuts-and-bolts`, `venusian-voyager/contracts`, `venusian-voyager/nuts-and-bolts`, `venusian-voyager/vessel`. Never `scrapyard-io/framework` or `venusian/framework`. `gpio/i2c`, `venusian-voyager/io-pools` and the adapters are `suggest`.
- **Chip = `Bootable` + `Sensor`.** Boot shuts the chip down, writes every register, starts it and reads ALS_CONF back.
- **Every change of settings restarts the chip**, in one transaction: shut down, the registers, ALS_CONF. A change made while it runs gives one result that mixes both settings (seen on the chip).
- **A result is whole 1.25 integration times after a start.** The chip takes 1.11. `collect()` is `null` until then; `measure()` waits it out.
- **Ranging is `VEML7700Range`**, the application note's flow chart as steps; `after()` decides from the counts alone. `collectRanged()` is one turn, `measureRanged()` runs it to the end.
- **Lux is corrected at gain 1/8 and 1/4 only**, as the application note says.
- **The window is kept as light levels.** `watch()` takes counts at the settings in force; every later `configure()`, ranging included, writes ALS_WH and ALS_WL again at the new sensitivity. A configuration with interrupts off stops the watch.
- **A flag is one excursion.** The chip raises it when the light leaves the window and not again until a result is back inside; shutting down clears it, so a restart leaves none behind (both seen on the chip). The fake's `land()` does the same.
- **The chip has no INT pin**, so `interrupts()`, the `VEML7700Interrupts` dispatcher, reads the flags: handlers, `poll()`, `wait()`, and `attach()` onto a loop, where a timer checks once per integration time and posts `VEML7700InterruptEvent`s. One check reads ALS_INT and both channels in one transaction.
- **Factories are the config shape.** `ConjuresVEML7700::i2c()` parameters are exactly a `circuits.veml7700.configs.*` entry's keys. A new config key = a new factory parameter, and the reverse. Values are checked before the bus is touched.
- **Registers are `readonly` breakouts** with named fields; `fromByte()` then `toByte()` gives the word back, and a test proves it.
- **Config** merges under `circuits.veml7700`; publish tag `veml7700-config` → `config/circuits/veml7700.php`. The package default is `driver => 'none'`.
- **Exceptions** descend from `GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException`.
- Enums FULLY UPPERCASE cases. No class constants. `is_null($x)` over `$x === null`.

## Verification

```bash
vendor/bin/pest            # FakeVEML7700; no hardware
```

Run it as `.okf/runbooks/testing.md` describes, in a fresh copy with every dependency from Packagist, on PHP 8.4, 8.5 and 8.6 before every commit; CI runs the same three on Ubuntu 24.04. Suites stay hardware-free; `.okf/runbooks/hardware-smoke.md` has the live check.

Hardware truth: a VEML7700 at `0x10` on I2C bus 1 of the bench Raspberry Pi (`fnk`). A reading is proven only by that chip.
