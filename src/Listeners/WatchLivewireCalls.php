<?php

declare(strict_types=1);

namespace Atendwa\ActionWatch\Listeners;

use Atendwa\ActionWatch\Support\Measurement;
use Atendwa\ActionWatch\Support\Settings;
use Atendwa\ActionWatch\Support\Watcher;
use Closure;
use Illuminate\Support\Str;
use Livewire\Component;
use Throwable;

final class WatchLivewireCalls
{
    private ?Measurement $running = null;

    public function __construct(private readonly Watcher $watcher) {}

    public function start(Component $component, string $method): ?Closure
    {
        $name = $component::class . '::' . $method;

        if (Str::startsWith($method, ['$', '__']) || Settings::ignores($name)) {
            return null;
        }

        $this->running = $this->watcher->start($name);

        return $this->finish(...);
    }

    public function fail(Throwable $exception): void
    {
        if ($this->running instanceof Measurement) {
            $this->watcher->finishAfter($this->running, $exception);
            $this->running = null;
        }
    }

    private function finish(mixed $result): mixed
    {
        if ($this->running instanceof Measurement) {
            $this->watcher->finish($this->running);
            $this->running = null;
        }

        return $result;
    }
}
