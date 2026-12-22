---
type: Concept
title: Measuring
description: Restart on change, when a result is whole, lux and its correction, ranging, live reference.
tags: [measuring, lux, auto-range, timing]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-22T12:00:00Z }
sources:
  - id: base
    resource: src/VEML7700.php
    title: VEML7700
  - id: range
    resource: src/Enums/VEML7700Range.php
    title: VEML7700Range
  - id: datasheet
    resource: https://www.vishay.com/docs/84286/veml7700.pdf
    title: VEML7700 datasheet, Rev. 1.8, 28-Nov-2024
  - id: appnote
    resource: https://www.vishay.com/docs/84323/designingveml7700.pdf
    title: Designing the VEML7700 Into an Application
---

# When a result is whole

The chip integrates over and over; ALS and WHITE hold the last finished result. Settings changed while it runs give one result that mixes the old and the new: from 100 ms to 400 ms at gain 1/4 it read 2876, then 2299 and steady. Shut down and started again, the first result is whole. So every change goes out as one transaction: ALS_CONF with ALS_SD set, the other registers, ALS_CONF.[^base] No pause is needed between the two.

The first result comes 1.11 integration times after the start (28, 56, 111, 223, 445 and 889 ms). The driver allows 2.5 ms[^appnote] and 1.25. Until then the register reads 0, or now and then 1 to 3, so the wait is by time, not by value. Power saving does not delay the first result, only the ones after it.

# Lux

Counts × 0.0042 × (800 / ms) × (2 / gain).[^datasheet] At gain 1/8 and 1/4 the reading's `lux` then goes through the application note's polynomial, 6.0135e-13x⁴ − 9.3924e-9x³ + 8.1488e-5x² + 1.0023x: under 1 % at 100 lx, 8 % at 1000. The note shows it to about 100 klx; beyond, the polynomial climbs faster than the light.

# Ranging

`VEML7700Range` runs from gain 1/8 at 25 ms to gain 2 at 800 ms.[^range] 100 counts or fewer step up, more than 10,000 step down. Settings that are not a step go to gain 1/8 at 100 ms, where the flow chart starts, and so does a saturated reading on a more sensitive step.

# The window

`watch()` sets it in counts at the settings in force, and ranging keeps it at the same light levels. Its flags and how they are delivered: [interrupts](/interrupts.md).

# Live reference

The chip on fnk, 2026-12-21, steady room light, every gain at every integration time:

| Gain | Lux across 25 to 800 ms |
|---|---|
| 2 | 137.8 to 139.9 |
| 1 | 138.2 to 139.0 |
| 1/4 | 152.7 to 156.0 |
| 1/8 | 152.7 to 156.0 |

The two low gains read about 11 % above the two high ones before any correction (153.8 to 138.3): that is this chip's gain, so a ranged reading can step by that much where the gain changes. `measure()` on a finished result took 0.4 ms; ranging from gain 2 at 800 ms to 200 ms took 1.8 s.

# Related

* [interrupts](/interrupts.md) · [hardware smoke](/runbooks/hardware-smoke.md)

[^base]: VEML7700
[^range]: VEML7700Range
[^datasheet]: VEML7700 datasheet
[^appnote]: Designing the VEML7700 Into an Application
