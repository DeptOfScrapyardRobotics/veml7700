# dept-of-scrapyard-robotics/veml7700 Update Log

## 2026-12-21
* **Version**: 0.12.0 with the scrapyard-io 0.12 ecosystem, rebuilt on `gpio/*` ^0.12.0 from 0.4.0. Settings go out as breakouts with a restart; readings carry lux, both channels and their configuration; ranging can be waited for or taken a turn at a time. [overview](/overview.md), [measuring](/measuring.md), [wiring config](/wiring-config.md), both runbooks.
* **Rename**: the package, namespace and classes were `VEML7000`. The chip is the VEML7700.
* **Correction**: 0.4.0 wrote the gain to bits 13:12 of ALS_CONF and the integration time to bits 15:12. They are bits 12:11 and 9:6, so of its settings only gain 1 and 100 ms reached the chip as asked.
* **Correction**: 0.4.0 had the multipliers of gain 1/8 and 1/4 exchanged.
* **Correction**: 0.4.0 put the power saving mode in bits 5:4 of POWER_SAVING. It is bits 2:1.
* **Correction**: 0.4.0's auto-ranging lowered only the integration time in bright light, so it stayed saturated at a high gain.
* **Verified**: 53 passed on PHP 8.4, 8.5 and 8.6, each NTS and ZTS, on macOS, on `gpio/*`, `venusian-voyager/*` and Pest from Packagist. Live on the VEML7700 on fnk.

## 2026-12-22
* **Addition**: `$veml->interrupts()`, a dispatcher for the window's two flags with handlers, `poll()`, `wait()` and `attach()` onto an event loop, mailing `VEML7700InterruptEvent`s. [interrupts](/interrupts.md).
* **Change**: a watched window keeps its light levels when the sensitivity changes, so ranging and a window work together; `window()` and `watching()` report it.
* **Finding**: the chip raises a flag once per excursion and clears both when shut down. The fake now does the same.
* **Change**: CI is PHP 8.4, 8.5 and 8.6 on Ubuntu 24.04, the reuse check inside each job.
* **Verified**: 71 passed on PHP 8.4, 8.5 and 8.6 on macOS, each in a fresh copy on `gpio/*`, `venusian-voyager/*` and Pest from Packagist. Live on the VEML7700 on fnk: by `wait()` and on the app's loop.
