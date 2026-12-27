<?php

declare(strict_types=1);

namespace Atendwa\ActionWatch\Listeners;

use Atendwa\ActionWatch\Support\Measurement;
use Atendwa\ActionWatch\Support\Settings;
use Atendwa\ActionWatch\Support\Watcher;
use Filament\Actions\Action;
use Filament\Actions\Enums\ActionStatus;
use Throwable;
use WeakMap;

final class WatchFilamentActions
{
    /**
     * @var WeakMap<Action, Measurement>
     */
    private WeakMap $running;

    public function __construct(private readonly Watcher $watcher)
    {
        $this->running = new WeakMap;
    }

    public function start(Action $action): void
    {
        $livewire = $action->getLivewire();
        $name = ($livewire === null ? '' : $livewire::class) . '@' . $action->getName();

        if (! Settings::ignores($name)) {
            $this->running[$action] = $this->watcher->start($name);
        }
    }

    public function finish(Action $action): void
    {
        $measurement = $this->running[$action] ?? null;
        unset($this->running[$action]);

        if ($measurement instanceof Measurement) {
            $this->watcher->finish($measurement, isFailed: $action->getStatus() === ActionStatus::Failure);
        }
    }

    public function fail(Throwable $exception): void
    {
        foreach (array_reverse(iterator_to_array($this->running, preserve_keys: false)) as $measurement) {
            $this->watcher->finishAfter($measurement, $exception);
        }

        $this->running = new WeakMap;
    }
}
