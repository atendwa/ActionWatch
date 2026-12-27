# Changelog

All notable changes to `atendwa/action-watch` are documented here, in the form of [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [2.0.0] - 2026-12-27

A new design. [How to upgrade](https://github.com/atendwa/action-watch/blob/develop/README.md#upgrading-from-1x).

### Added

- Filament actions and Livewire methods are measured by themselves.
- `ActionWatch::measure()` for your own code. It also stores runs that fail.
- A card and a recorder for Laravel Pulse.
- `action-watch:show` lists the slowest actions.
- The event `ActionMeasured`, a sample rate, limits for single actions, and names to ignore.
- The plugin and the config choose the page's cluster, group, parent item, sort, label, icons and address, for each panel.

### Changed

- On in the `local` environment only, until `ACTION_WATCH_ENABLED=true`.
- Runs are stored after the response, in the new table `action_watch_runs`. Totals are added up when you look at them.
- The Filament page is optional, and closed outside `local` until you define the gate `viewActionWatch`.
- Needs PHP 8.3 and Laravel 12.20 or 13, and nothing that is missing from Packagist.

### Removed

- The trait `UsesPerformanceWatcher`, `finish()`, and the commands `action-watch:install` and `action-watch:prune`. Use `model:prune`.

### Fixed

- An action inside another one no longer spoils the time and queries of both.
- Memory is that of the action, not the highest of the whole process.
- Queries on every connection count, and the query log of other tools is left alone.
- Runs over the memory limit are counted. The number was always 0.

## 1.0.0 to 1.0.7 - 2025-06-03 to 2025-12-03

- First releases.

[2.0.0]: https://github.com/atendwa/action-watch/releases/tag/v2.0.0
