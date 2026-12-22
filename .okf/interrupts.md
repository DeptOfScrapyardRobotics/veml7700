---
type: Guide
title: Interrupts
description: The watched window and its two flags through $veml->interrupts() — once per excursion, handlers, poll(), wait(), and the event loop, where a timer checks once per integration time and every crossing is mailed.
resource: src/VEML7700Interrupts.php
tags: [interrupts, window, thresholds, event-loop, mail]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-22T12:00:00Z }
sources:
  - id: interrupts
    resource: src/VEML7700Interrupts.php
    title: VEML7700Interrupts
  - id: event
    resource: src/VEML7700InterruptEvent.php
    title: VEML7700InterruptEvent
  - id: base
    resource: src/VEML7700.php
    title: VEML7700::watch()
  - id: status
    resource: src/Breakouts/VEML7700InterruptStatus.php
    title: VEML7700InterruptStatus
---

# Pieces

| Piece | Role |
|---|---|
| `VEML7700InterruptFunction` | `BELOW` (bit 15) and `ABOVE` (bit 14) of ALS_INT |
| `VEML7700Interrupts` | the dispatcher, one per chip: `$veml->interrupts(?string $name)`, named `veml7700` unless given a name[^interrupts] |
| `VEML7700InterruptEvent` | one crossing: `source`, `function`, `timestamp_ns`, `reading`; a `NamedSignal` mailed as `<source>.<function>`, such as `veml7700.above`[^event] |

# The window

`watch($low, $high, $persistence)` takes counts at the settings in force, sets ALS_INT_EN and restarts the chip. The driver keeps the window as light levels, lux before correction, and every later `configure()`, the ones ranging makes included, writes ALS_WH and ALS_WL again in counts at the new sensitivity: 100 to 2,000 at gain 1/8 and 25 ms is 200 to 4,000 at gain 1/4. A level past the top of the counts is held at 65535, and a high threshold given as 65535 stays there. `window()` gives it in counts now. `unwatch()`, or a configuration with interrupts off, stops it.[^base]

# The flags

Seen on the chip:[^status]

* A flag is raised once when the light leaves the window, after ALS_PERS results in a row outside, and not again while it stays outside. A result back inside lets it be raised again.
* A light already outside when the watch starts raises it after the first results.
* With ALS_INT_EN clear no flag is raised.
* Reading ALS_INT clears both. Shutting the chip down clears both too, so the restart every change of settings makes leaves none behind.

# One check

The chip has no interrupt pin. One check reads ALS_INT, ALS and WHITE in one transaction (`flagsAndResult()`): each flag set becomes an event carrying that result, stamped with the time of the read, and runs its handlers. Nothing is read while no window is watched or the chip is shut down.

| Call | Waits | Reads the chip |
|---|---|---|
| `poll()` | never | once |
| `wait($timeout_ms)` | until a crossing or the timeout | every `$poll_interval_us` (5 ms) |

# On the event loop

`attach($loop, $interval_s = null)` runs a timer named `<name>.sampler` while a window is watched: every `$interval_s`, or once per integration time when none is given, following each change of settings (`rerouted()`). Each event a check finds is posted to the loop as mail; handlers run too. A first check runs at once. `samplingInterval()` says what the timer runs at, or null. `detach()` takes it off, and `close()` calls it.

# Live reference

The chip on fnk, 2026-12-22, gain 1/8 at 100 ms, about 260 counts of steady room light.

| | |
|---|---|
| A window the light is already above | `above` 224 ms after the watch; nothing more in 600 ms held there |
| A window around the light | nothing in 600 ms |
| A window above the light | `below` after 225 ms |
| `FOUR_TIMES` | `above` after 559 ms |
| Window 129 to 518, then gain 1/4 at 200 ms | 516 to 2072, the light at 1047 counts, nothing fired |
| On the loop, checked every 0.1 s | window moved below the light at 0.50 s: `above` mailed at 0.80 s; moved around it: nothing; moved above it at 2.51 s: `below` mailed at 2.81 s |

Written straight to the chip: a threshold moved across the light while it runs raises the flag on the next result, and moved back inside lets it be raised again.

# Related

* [measuring](/measuring.md) · [hardware smoke](/runbooks/hardware-smoke.md)

[^interrupts]: VEML7700Interrupts
[^event]: VEML7700InterruptEvent
[^base]: VEML7700::watch()
[^status]: VEML7700InterruptStatus
