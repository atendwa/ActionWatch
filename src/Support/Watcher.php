<?php

declare(strict_types=1);

namespace Atendwa\ActionWatch\Support;

use Atendwa\ActionWatch\Actions\StoreRuns;
use Atendwa\ActionWatch\Events\ActionMeasured;
use Carbon\CarbonImmutable;
use Closure;
use Throwable;

final class Watcher
{
    private const int LARGEST_BUFFER = 100;

    private int $queries = 0;

    /**
     * @var list<Measurement>
     */
    private array $running = [];

    /**
     * @var list<ActionMeasured>
     */
    private array $measured = [];

    public function __construct(private readonly StoreRuns $storeRuns) {}

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     *
     * @return TResult
     *
     * @throws Throwable
     */
    public function measure(string|object $action, Closure $callback): mixed
    {
        if (! Settings::isEnabled()) {
            return $callback();
        }

        $measurement = $this->start(is_object($action) ? $action::class : $action);

        try {
            $result = $callback();
        } catch (Throwable $exception) {
            $this->finishAfter($measurement, $exception);

            throw $exception;
        }

        $this->finish($measurement);

        return $result;
    }

    public function start(string $name): Measurement
    {
        $this->noteMemory();
        memory_reset_peak_usage();

        return $this->running[] = new Measurement($name, hrtime(true), memory_get_usage(), $this->queries);
    }

    public function finish(Measurement $measurement, bool $isFailed = false): void
    {
        $now = hrtime(true);
        $this->noteMemory();

        if ($this->close($measurement) && Settings::isInSample()) {
            $this->record($measurement, $measurement->milliseconds($now), $isFailed);
        }
    }

    public function finishAfter(Measurement $measurement, Throwable $exception): void
    {
        Settings::isNoFailure($exception) ? $this->close($measurement) : $this->finish($measurement, isFailed: true);
    }

    public function countQuery(): void
    {
        ++$this->queries;
    }

    public function flush(): void
    {
        $measured = $this->measured;
        $this->measured = [];

        $queries = $this->queries;
        rescue(fn () => $this->storeRuns->execute($measured));
        $this->queries = $queries;
    }

    private function noteMemory(): void
    {
        $peak = memory_get_peak_usage();

        foreach ($this->running as $measurement) {
            $measurement->noteMemory($peak);
        }
    }

    private function close(Measurement $measurement): bool
    {
        $position = array_search($measurement, $this->running, true);

        if ($position === false) {
            return false;
        }

        $this->running = array_slice($this->running, 0, $position);

        return true;
    }

    private function record(Measurement $measurement, int $duration, bool $isFailed): void
    {
        $queries = $measurement->queries($this->queries);
        $memory = $measurement->memory();

        $run = new ActionMeasured(
            name: $measurement->name,
            duration: $duration,
            queries: $queries,
            memory: $memory,
            isFailed: $isFailed,
            isOverLimit: Limits::for($measurement->name)->areExceeded($duration, $queries, $memory),
            userId: $this->userId(),
            measuredAt: CarbonImmutable::now(),
        );

        rescue(fn () => event($run));

        when((bool) config('action-watch.database'), fn () => $this->keep($run));
    }

    private function keep(ActionMeasured $run): void
    {
        $this->measured[] = $run;

        count($this->measured) < self::LARGEST_BUFFER
            ? defer($this->flush(...), self::class, always: true)
            : $this->flush();
    }

    private function userId(): ?string
    {
        $id = config('action-watch.user.store') ? auth()->id() : null;

        return $id === null ? null : (string) $id;
    }
}
