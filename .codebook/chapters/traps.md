---
title: Traps
summary: Looks safe and is not, or looks odd and is right.
kind: reference
needs: [from-start-to-table]
---

## The peak of memory belongs to the whole process

```codebook
show: src/Support/Watcher.php#Watcher.start
focus: memory_reset_peak_usage
```

PHP knows one peak, for everything since the process began. So it is set back when a measurement starts, after telling the peak to the ones already
running. Another tool that reads the peak at the end of the request sees a lower number.

## Queries are counted, not logged

Version 1 used Laravel's query log. It emptied the log of other tools and saw one connection only. Do not go back to it: the event
`QueryExecuted` comes from every connection and keeps nothing in memory.

## Filament sends the action itself

The events have classes, but Filament sends the action under the class name, not an object of that class. The listeners take both, in case that is put
right one day.

```codebook
show: src/Providers/ActionWatchServiceProvider.php#ActionWatchServiceProvider.watchFilament
```

## The row on the page is a total

```codebook
show: src/Filament/Pages/ActionWatchPage.php#ActionWatchPage.resolveTableRecord
```

The ID of a total is that of its newest run, so it changes when the action runs again while somebody looks at the page. That is why the row is found again
by its name.

> [!careful]
> Who is allowed to see the page is the gate `viewActionWatch`. Without one, only the local environment is let in.

```quiz
ask: Nothing is measured on a server, though the package is installed. What is the first thing to look at?
right: Whether `ACTION_WATCH_ENABLED` is true there
wrong: Whether the gate `viewActionWatch` lets you in
wrong: Whether the recorder is in `config/pulse.php`
why: Without that setting it is on in the local environment only. The gate decides who sees the figures, and the recorder only fills Pulse.
```
