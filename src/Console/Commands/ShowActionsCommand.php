<?php

declare(strict_types=1);

namespace Atendwa\ActionWatch\Console\Commands;

use Atendwa\ActionWatch\Models\ActionWatchRun;
use Atendwa\ActionWatch\Queries\ActionTotalsQuery;
use Atendwa\ActionWatch\Support\Megabytes;
use Illuminate\Console\Command;

final class ShowActionsCommand extends Command
{
    protected $signature = 'action-watch:show {--hours=24 : How far back to look} {--limit=20 : How many actions to show}';

    protected $description = 'Show the slowest actions, with their queries and memory';

    public function handle(): int
    {
        $hours = max(1, (int) $this->option('hours'));

        $totals = ActionTotalsQuery::since(now()->subHours($hours))
            ->orderByDesc('longest_duration')
            ->limit(max(1, (int) $this->option('limit')))
            ->get();

        if ($totals->isEmpty()) {
            $this->components->info("Nothing was measured in the last {$hours} hours.");

            return self::SUCCESS;
        }

        $this->table(
            ['Action', 'Runs', 'Average', 'Slowest', 'Most queries', 'Most memory', 'Over limit', 'Failed'],
            $totals->map($this->row(...))->all(),
        );

        return self::SUCCESS;
    }

    /**
     * @return list<mixed>
     */
    private function row(ActionWatchRun $total): array
    {
        return [
            $total->name,
            $total->getAttribute('runs'),
            $this->milliseconds($total->getAttribute('average_duration')),
            $this->milliseconds($total->getAttribute('longest_duration')),
            $total->getAttribute('most_queries'),
            Megabytes::format($total->getAttribute('most_memory')),
            $total->getAttribute('runs_over_limit'),
            $total->getAttribute('failed_runs'),
        ];
    }

    private function milliseconds(mixed $duration): string
    {
        return (is_numeric($duration) ? number_format((float) $duration) : '0') . ' ms';
    }
}
