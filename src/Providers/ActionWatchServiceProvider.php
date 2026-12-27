<?php

declare(strict_types=1);

namespace Atendwa\ActionWatch\Providers;

use Atendwa\ActionWatch\Console\Commands\ShowActionsCommand;
use Atendwa\ActionWatch\Listeners\WatchFilamentActions;
use Atendwa\ActionWatch\Listeners\WatchLivewireCalls;
use Atendwa\ActionWatch\Pulse\ActionsCard;
use Atendwa\ActionWatch\Support\Settings;
use Atendwa\ActionWatch\Support\Watcher;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\Events\ActionCalled;
use Filament\Actions\Events\ActionCalling;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\ServiceProvider;
use Laravel\Pulse\Pulse;
use Livewire\Component;
use Livewire\Livewire;
use Override;
use Throwable;

final class ActionWatchServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/action-watch.php', 'action-watch');

        $this->app->scoped(WatchFilamentActions::class);
        $this->app->scoped(WatchLivewireCalls::class);
        $this->app->scoped(Watcher::class);
    }

    public function boot(Dispatcher $events, Gate $gate): void
    {
        $gate->define('viewActionWatch', fn (mixed $user = null): bool => $this->app->isLocal());

        when(config('action-watch.database'), fn () => $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations'));

        when($this->app->runningInConsole(), $this->registerForConsole(...));

        $this->app->booted(function (): void {
            when(class_exists(Pulse::class), fn () => Livewire::component('action-watch.actions', ActionsCard::class));
        });

        when(Settings::isEnabled(), fn () => $this->watch($events));
    }

    private function watch(Dispatcher $events): void
    {
        $events->listen(QueryExecuted::class, fn () => $this->app->make(Watcher::class)->countQuery());

        when(Settings::watches('filament'), fn () => $this->watchFilament($events));

        when(class_exists(Livewire::class), fn () => $this->app->booted($this->watchLivewire(...)));
    }

    private function watchFilament(Dispatcher $events): void
    {
        $events->listen(ActionCalling::class, function (Action|ActionCalling $action): void {
            $this->app->make(WatchFilamentActions::class)->start($action instanceof Action ? $action : $action->getAction());
        });

        $events->listen(ActionCalled::class, function (Action|ActionCalled $action): void {
            $this->app->make(WatchFilamentActions::class)->finish($action instanceof Action ? $action : $action->getAction());
        });
    }

    private function watchLivewire(): void
    {
        Livewire::listen('exception', function (mixed $component, Throwable $exception): void {
            $this->app->make(WatchFilamentActions::class)->fail($exception);
            $this->app->make(WatchLivewireCalls::class)->fail($exception);
        });

        when(Settings::watches('livewire'), fn () => Livewire::listen(
            'call',
            fn (Component $component, string $method): ?Closure => $this->app->make(WatchLivewireCalls::class)->start($component, $method),
        ));
    }

    private function registerForConsole(): void
    {
        $this->publishesMigrations([
            __DIR__ . '/../../database/migrations' => $this->app->databasePath('migrations'),
        ], 'action-watch-migrations');

        $this->publishes([
            __DIR__ . '/../../config/action-watch.php' => $this->app->configPath('action-watch.php'),
        ], 'action-watch-config');

        $this->commands([ShowActionsCommand::class]);
    }
}
