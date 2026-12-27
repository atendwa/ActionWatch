<?php

declare(strict_types=1);

namespace Atendwa\ActionWatch\Pulse;

use Atendwa\ActionWatch\Events\ActionMeasured;
use Laravel\Pulse\Entry;
use Laravel\Pulse\Pulse;
use Laravel\Pulse\Recorders\Concerns\Ignores;
use Laravel\Pulse\Recorders\Concerns\Sampling;

final class ActionRecorder
{
    use Ignores;
    use Sampling;

    /**
     * @var class-string
     */
    public string $listen = ActionMeasured::class;

    public function __construct(private readonly Pulse $pulse) {}

    public function record(ActionMeasured $run): void
    {
        if (! $this->shouldSample() || $this->shouldIgnore($run->name)) {
            return;
        }

        $at = $run->measuredAt;

        $this->pulse->record('action_watch_duration', $run->name, $run->duration, $at)->avg()->max()->count();
        $this->pulse->record('action_watch_queries', $run->name, $run->queries, $at)->max();
        $this->pulse->record('action_watch_memory', $run->name, $run->memory, $at)->max();

        when($run->isFailed, fn (): Entry => $this->pulse->record('action_watch_failed', $run->name, timestamp: $at)->count());
    }
}
