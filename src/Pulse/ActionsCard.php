<?php

declare(strict_types=1);

namespace Atendwa\ActionWatch\Pulse;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\View as ViewFactory;
use Laravel\Pulse\Livewire\Card;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Url;

#[Lazy]
final class ActionsCard extends Card
{
    private const int MOST_ACTIONS = 1000;

    /**
     * @var 'slowest'|'average'|'count'
     */
    #[Url(as: 'actions')]
    public string $orderBy = 'slowest';

    public function render(): View
    {
        [$figures, $time, $runAt] = $this->remember($this->figures(...), $this->orderBy);

        return ViewFactory::file(__DIR__ . '/../../resources/views/pulse/actions.blade.php', [
            'figures' => $figures,
            'runAt' => $runAt,
            'time' => $time,
        ]);
    }

    /**
     * @return array<string, Collection<array-key, mixed>>
     */
    private function figures(): array
    {
        return [
            'queries' => $this->aggregate('action_watch_queries', 'max', limit: self::MOST_ACTIONS)->pluck('max', 'key'),
            'memory' => $this->aggregate('action_watch_memory', 'max', limit: self::MOST_ACTIONS)->pluck('max', 'key'),
            'failed' => $this->aggregate('action_watch_failed', 'count', limit: self::MOST_ACTIONS)->pluck('count', 'key'),
            'actions' => $this->aggregate('action_watch_duration', ['avg', 'max', 'count'], match ($this->orderBy) {
                'average' => 'avg',
                'count' => 'count',
                default => 'max',
            }),
        ];
    }
}
