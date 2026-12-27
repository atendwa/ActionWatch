---
title: What it is
summary: A stopwatch for actions, with a count of queries and memory.
kind: introduction
---

A page that loads slowly shows itself. A button that is slow only when somebody else presses it does not. This package measures each action,
keeps the figures, and adds them up per action. For how to use it, read the README.

**The rule that must never break: measuring never changes what the action does.** A broken table or listener is reported, and the action goes on.

| You want to change | Go to |
|---|---|
| What is measured, and how | [Watcher](src/Support/Watcher.php#Watcher) and [Measurement](src/Support/Measurement.php#Measurement) |
| When it is on, and what it skips | [Settings](src/Support/Settings.php#Settings) |
| When a run counts as over the limit | [Limits](src/Support/Limits.php#Limits) |
| What starts by itself | [WatchFilamentActions](src/Listeners/WatchFilamentActions.php#WatchFilamentActions) and [WatchLivewireCalls](src/Listeners/WatchLivewireCalls.php#WatchLivewireCalls) |
| The totals of each action | [ActionTotalsQuery](src/Queries/ActionTotalsQuery.php#ActionTotalsQuery) |
| The Pulse card | [ActionRecorder](src/Pulse/ActionRecorder.php#ActionRecorder) and [ActionsCard](src/Pulse/ActionsCard.php#ActionsCard) |
| The Filament page, and where it appears | [ActionWatchPage](src/Filament/Pages/ActionWatchPage.php#ActionWatchPage) and [ActionWatchPlugin](src/ActionWatchPlugin.php#ActionWatchPlugin) |

## Words

A **run** is one time an action was done, and one row in the table. A **measurement** is a run that has not ended yet.

## Run it here

```bash
composer install
composer quality         # Pint, Rector, Sloppy, PHPStan and Pest
composer test:coverage   # needs pcov
```

The tests need no application: they bring their own panels and page. Filament, Livewire and Pulse are optional, and an arch test keeps them out of
the core.

```list
of: packages
illuminate/support: Fixes which versions of Laravel work.
illuminate/console: The command.
illuminate/database: The table, and the event that tells about each query.
```

```list
of: commands
action-watch:show: The same totals as the Filament page, for a server without a panel.
```
