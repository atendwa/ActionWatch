# atendwa/action-watch

[![PHP](https://img.shields.io/packagist/dependency-v/atendwa/action-watch/php?label=php&color=777BB4)](https://packagist.org/packages/atendwa/action-watch)
[![Laravel](https://img.shields.io/packagist/dependency-v/atendwa/action-watch/illuminate%2Fsupport?label=laravel&color=FF2D20)](https://packagist.org/packages/atendwa/action-watch)
[![Filament](https://img.shields.io/badge/filament-%5E5%20(optional)-FDAE4B)](https://filamentphp.com)
[![Release](https://img.shields.io/packagist/v/atendwa/action-watch?label=release&color=007EC6)](https://packagist.org/packages/atendwa/action-watch)
[![License](https://img.shields.io/packagist/l/atendwa/action-watch?label=license&color=97CA00)](https://github.com/atendwa/action-watch/blob/develop/LICENSE.md)
[![Tests](https://github.com/atendwa/action-watch/actions/workflows/tests.yml/badge.svg?branch=develop)](https://github.com/atendwa/action-watch/actions/workflows/tests.yml)
[![Quality](https://github.com/atendwa/action-watch/actions/workflows/quality.yml/badge.svg?branch=develop)](https://github.com/atendwa/action-watch/actions/workflows/quality.yml)

Shows how long your Laravel actions take, how many queries they run and how much memory they use. Measures Filament and Livewire by itself, and
feeds Laravel Pulse.

Laravel Debugbar shows one request at a time, on your own machine. Action Watch adds up every run of an action, on any server where you turn it on.

<img class="filament-hidden" src="https://raw.githubusercontent.com/atendwa/action-watch/develop/art/cover.jpg" alt="Action Watch for Laravel and Filament">

![The actions of the last day, with their time, queries and memory](https://raw.githubusercontent.com/atendwa/action-watch/develop/art/actions.jpg)

## Requirements

- PHP 8.3 or newer
- Laravel 12.20 or newer, or 13
- Optional: Filament 5 for a page with the figures, Laravel Pulse 1.7 for a card

## Installation

```bash
composer require atendwa/action-watch
php artisan migrate
```

It is on in the `local` environment only. Click around, then look at the slowest actions:

```bash
php artisan action-watch:show --hours=24 --limit=20
```

### In production

Turn it on with `ACTION_WATCH_ENABLED=true`. On a busy server, measure a part of the runs, for example one in ten with
`ACTION_WATCH_SAMPLE_RATE=0.1`.

Delete old runs every day, in `routes/console.php`:

```php
Schedule::command('model:prune', ['--model' => [\Atendwa\ActionWatch\Models\ActionWatchRun::class]])->daily();
```

Each run stores the ID of the signed-in user. `ACTION_WATCH_STORE_USER=false` leaves it out.

## Configuration

| Environment | Default | Meaning |
|---|---|---|
| `ACTION_WATCH_ENABLED` | only in `local` | `true` or `false` for this environment |
| `ACTION_WATCH_SAMPLE_RATE` | `1` | the part of the runs to keep, from 0 to 1 |
| `ACTION_WATCH_FILAMENT` | `true` | measure Filament actions |
| `ACTION_WATCH_LIVEWIRE` | `true` | measure methods of Livewire components |
| `ACTION_WATCH_MAX_DURATION` | `1000` | limit in milliseconds |
| `ACTION_WATCH_MAX_QUERIES` | `30` | limit of queries |
| `ACTION_WATCH_MAX_MEMORY` | `32` | limit in megabytes |
| `ACTION_WATCH_DATABASE` | `true` | `false` keeps no table, for use with Pulse only |
| `ACTION_WATCH_RETENTION_DAYS` | `30` | age at which `model:prune` deletes a run |
| `ACTION_WATCH_STORE_USER` | `true` | store who ran the action |

`php artisan vendor:publish --tag=action-watch-config` publishes the other settings:

| Key | Meaning |
|---|---|
| `overrides` | other limits for some actions: `['App\Actions\Import*' => ['duration' => 20000]]` |
| `ignore` | names that are not measured by themselves, `*` matches anything |
| `ignore_exceptions` | exceptions that are no failure, such as a form filled in wrongly; those runs are not stored |
| `user.title_attribute` | column that names a user in Filament |
| `page.*` | [where the page goes](#where-the-page-goes) in Filament |

## Usage

### By itself

| What | Name of the action |
|---|---|
| A Filament action, bulk actions included | `App\Filament\Pages\Orders@approve` |
| A method of a Livewire component, such as saving a Filament form | `App\Filament\Resources\Orders\Pages\EditOrder::save` |

A Filament action is measured from the moment its form is valid.

### Your own code

```php
use Atendwa\ActionWatch\Facades\ActionWatch;

$invoice = ActionWatch::measure(SendInvoice::class, fn () => $sendInvoice->execute($order));
```

`measure()` returns what the function returns. When it throws, the run is stored as failed and the exception goes on. Measurements may be inside each
other; the outer one includes the inner one.

This also works in jobs and commands.

### Laravel Pulse

Add the recorder to `config/pulse.php`:

```php
'recorders' => [
    \Atendwa\ActionWatch\Pulse\ActionRecorder::class => [
        'sample_rate' => 1,
        'ignore' => [],
    ],
],
```

and the card to the [dashboard of Pulse](https://laravel.com/docs/pulse#dashboard-customization):

```blade
<livewire:action-watch.actions cols="full" />
```

### Filament

```php
use Atendwa\ActionWatch\ActionWatchPlugin;

$panel->plugin(ActionWatchPlugin::make());
```

The page shows the totals of each action over the last hour, day, week or month, and its latest runs with who ran them. Outside `local`, say who may
see it:

```php
Gate::define('viewActionWatch', fn (User $user): bool => $user->is_admin);
```

#### Where the page goes

```php
ActionWatchPlugin::make()
    ->cluster(Settings::class)
    ->navigationGroup('System')
    ->navigationSort(20);
```

| Method | Key in `page` |
|---|---|
| `cluster()` | `cluster` |
| `navigationGroup()` | `group` |
| `navigationParentItem()` | `parent_item`; the item must exist in the same group |
| `navigationSort()` | `sort` |
| `registerNavigation()` | `navigation`; `false` hides it from the menu |
| `navigationLabel()` | `label` |
| `navigationIcon()`, `activeNavigationIcon()` | `icon`, `active_icon` |
| `slug()` | `slug` |

The plugin's settings hold for its own panel and win over the config.

### Your own alerts

Every run sends an event, for example to log the ones over the limit:

```php
use Atendwa\ActionWatch\Events\ActionMeasured;

Event::listen(function (ActionMeasured $run): void {
    if ($run->isOverLimit) {
        Log::warning("{$run->name} took {$run->duration} ms and {$run->queries} queries.");
    }
});
```

## Limits

- Times are in whole milliseconds. Memory is the highest use above what was in use at the start.
- An action that Filament halts or cancels is not stored.
- Work that an action puts on the queue is not part of its time.

## Upgrading from 1.x

Version 2 is a new design. Remove the trait `UsesPerformanceWatcher` and every `finish()`, and use `ActionWatch::measure()` where the code is not a
Filament action or Livewire method. Publish the config again. The old tables `action_watch_entries` and `action_watch_aggregates` are no longer used,
and you can drop them.

## Testing

```bash
composer install
composer quality
```

How it works inside is in the [Codebook](https://github.com/atendwa/action-watch/tree/develop/.codebook/chapters).

## Changelog

See [CHANGELOG.md](https://github.com/atendwa/action-watch/blob/develop/CHANGELOG.md).

## License

MIT. See [LICENSE.md](https://github.com/atendwa/action-watch/blob/develop/LICENSE.md).
