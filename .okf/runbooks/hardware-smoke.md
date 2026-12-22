---
type: Runbook
title: Hardware smoke
description: The VEML7700 on fnk, measured through a sketch in a bench app booted with the real providers.
tags: [hardware, smoke, raspberry-pi, i2c]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-22T12:00:00Z }
sources:
  - id: base
    resource: src/VEML7700.php
    title: VEML7700
---

# Rule

The Pest suite stays hardware-free. The chip is proven by a sketch in a scratch or bench app, never committed here.

# Bench

| Board | Bus | Driver |
|---|---|---|
| Raspberry Pi `fnk` | I2C bus 1, 0x10 | `native` (`microscrap/scrapyard-linux`) |

# The app

A Venusian app with the framework, `microscrap/scrapyard-linux` and this package, and the published `config/circuits/veml7700.php` naming `native`, device 1. A sketch:

1. `app('circuit')->conjure('veml7700')`, then `measure()` twice, timed: about 127 ms, then under 1 ms.
2. Every gain at every integration time: the first reading after `configure()` matches the next one.
3. `measureRanged()` from gain 2 at 800 ms: it settles between 100 and 10,000 counts.
4. `watch()` with a window around, below and above the light: no flag, `above`, `below`; a second read is clear.
5. Each power saving mode, then `shutdown()`, `wake()` and `measure()`.

Expected numbers: [measuring live reference](/measuring.md#live-reference).

A sketch for the window, which needs nobody at the bench, since the window can be set away from the light:

1. `watch()` with the light above, inside and below it, each followed by `interrupts()->wait()`: an event, none, an event; held outside, no second event.
2. `FOUR_TIMES`: the event comes four results later.
3. A window around the light, then `configure()` to another gain and integration time, and `measureRanged()`: `window()` follows and nothing fires.
4. `attach(app(Loop::class))`, then the window moved below, around and above the light: `above` mailed, nothing, `below` mailed.

Expected numbers: [interrupts live reference](/interrupts.md#live-reference).

# Related

* [measuring](/measuring.md) · [interrupts](/interrupts.md)
