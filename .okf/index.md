---
okf_version: "0.2"
---

# dept-of-scrapyard-robotics/veml7700

VEML7700 ambient light driver for `scrapyard-io/framework` 0.12. I2C, conjured from config, lux with Vishay's correction, auto-ranging with or without waiting, a watched window delivered by poll, wait or event loop.

Read this index first, open only concepts task needs. Every concept `status: draft` until human verifies.

# Concepts

* [Package](overview.md) - identity, requires, classes, errors.
* [Measuring](measuring.md) - restart on change, when a result is whole, lux and its correction, ranging, live reference.
* [Interrupts](interrupts.md) - the window and its flags through $veml->interrupts(): handlers, poll(), wait(), the event loop and its mail, live reference.
* [Wiring config](wiring-config.md) - circuits.veml7700 keys, the i2c() factory, provider merge, publish tag.

# Runbooks

* [Testing](runbooks/testing.md) - the suite from Packagist on PHP 8.4, 8.5 and 8.6, and the CI workflow.
* [Hardware smoke](runbooks/hardware-smoke.md) - the chip on fnk, through a sketch in a bench app.

# Log

* [log.md](log.md)
