---
type: Module
title: Wiring config
description: circuits.veml7700 keys, the i2c() factory, provider merge, publish tag.
resource: config/
tags: [config, conjure, catalog]
status: draft
generated: { by: claude-opus/5.6, at: 2026-12-21T23:30:00Z }
sources:
  - id: factory
    resource: src/Concerns/ConjuresVEML7700.php
    title: ConjuresVEML7700
  - id: provider
    resource: src/Providers/VEML7700ServiceProvider.php
    title: VEML7700ServiceProvider
---

# Keys

`config/veml7700.php` has `default_config` and `configs.i2c`, whose keys are exactly `i2c()`'s parameters[^factory]:

| Key | Default | Takes |
|---|---|---|
| `driver`, `device` | `'none'`, `''` | the I2C driver and bus |
| `slave` | `0x10` | the chip's one address |
| `gain` | `0.125` | 0.125, 0.25, 1, 2 |
| `integration_ms` | `100` | 25, 50, 100, 200, 400, 800 |
| `power_saving_mode` | `null` | 1 to 4, or null for none |
| `boot_now` | `true` (not in the file) | whether conjuring boots it |

A value the chip cannot take throws before the bus is touched.

# Provider

`register()` merges the file under `circuits.veml7700`. `boot()` publishes it under the `veml7700-config` tag to `config/circuits/veml7700.php`, and, when `circuit` is bound, catalogs `veml7700`.[^provider]

# Factory

`i2c()` resolves `gpio.i2c` from the container, shares a bus the app already connected, or connects it, then builds the transport and the chip.

# Related

* [overview](/overview.md)

[^factory]: ConjuresVEML7700
[^provider]: VEML7700ServiceProvider
