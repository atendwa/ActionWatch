<?php

declare(strict_types=1);

namespace Atendwa\ActionWatch\Queries;

use Atendwa\ActionWatch\Models\ActionWatchRun;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

final class ActionTotalsQuery
{
    /**
     * @return Builder<ActionWatchRun>
     */
    public static function since(CarbonInterface $start): Builder
    {
        $totals = ActionWatchRun::query()
            ->selectRaw('MAX(id) AS id, name, COUNT(*) AS runs, MAX(created_at) AS created_at')
            ->selectRaw('AVG(duration) AS average_duration, MAX(duration) AS longest_duration')
            ->selectRaw('AVG(queries) AS average_queries, MAX(queries) AS most_queries, MAX(memory) AS most_memory')
            ->selectRaw('SUM(CASE WHEN is_over_limit THEN 1 ELSE 0 END) AS runs_over_limit')
            ->selectRaw('SUM(CASE WHEN is_failed THEN 1 ELSE 0 END) AS failed_runs')
            ->where('created_at', '>=', $start)
            ->groupBy('name');

        return ActionWatchRun::query()->fromSub($totals, (new ActionWatchRun)->getTable());
    }
}
