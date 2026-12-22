---
type: Module
title: Package
description: VEML7700 ambient light driver for scrapyard-io/framework 0.12 — identity, requires, classes, errors.
resource: src/
tags: [overview, sensor, i2c, veml7700]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-22T12:00:00Z }
sources:
  - id: base
    resource: src/VEML7700.php
    title: VEML7700
  - id: exception
    resource: src/VEML7700Exception.php
    title: VEML7700Exception
---

# Identity

`dept-of-scrapyard-robotics/veml7700` 0.12.0, namespace `DeptOfScrapyardRobotics\Sensors\VEML7700\`. Requires `gpio/contracts`, `gpio/integrated-circuits`, `gpio/nuts-and-bolts` ^0.12.0 and `venusian-voyager/contracts`, `venusian-voyager/nuts-and-bolts`, `venusian-voyager/vessel` ^0.12.0. `venusian-voyager/io-pools` (the loop) is suggested. Its 0.4.0 was published as `dept-of-scrapyard-robotics/veml7000`, a misspelling of the chip.

# Classes

| Class | Role |
|---|---|
| `VEML7700` | `Bootable` + `Sensor`: `measure()`, `collect()`, `measureRanged()`, `collectRanged()`, `configure()`, `watch()`, `unwatch()`, `watching()`, `window()`, `flagsAndResult()`, `interrupts()`, `shutdown()`, `wake()`[^base] |
| `VEML7700Interrupts` | the dispatcher: `on()`, `off()`, `poll()`, `wait()`, `attach()`, `detach()`; see [interrupts](/interrupts.md) |
| `VEML7700InterruptEvent` | the light leaving the window, a `NamedSignal` with the latest reading |
| `VEML7700Reading` | `light`, `white`, `lux`, `configuration`; `uncorrected()`, `saturated()` |
| `VEML7700Configuration` | ALS_CONF: gain, integration time, persistence, interrupts, shut down; `resolution()` |
| `VEML7700PowerSaving`, `VEML7700InterruptStatus` | POWER_SAVING and ALS_INT |
| `VEML7700Range` | the auto-ranging steps and the choice of the next |
| `VEML7700Transport` | 16-bit register reads and writes, several to a checked transaction |

# Errors

`VEML7700Exception` (→ `CircuitException`)[^exception]: `notConnected`, `refused`, `busCannotSend`, `notConfigured` (what answers does not keep ALS_CONF), `shutDown`, `unsupported`, `thresholdOutOfRange`.

# Related

* [measuring](/measuring.md) · [interrupts](/interrupts.md) · [wiring config](/wiring-config.md)

[^base]: VEML7700
[^exception]: VEML7700Exception
