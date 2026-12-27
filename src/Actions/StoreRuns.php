<?php

declare(strict_types=1);

namespace Atendwa\ActionWatch\Actions;

use Atendwa\ActionWatch\Events\ActionMeasured;
use Atendwa\ActionWatch\Models\ActionWatchRun;
use Illuminate\Support\Str;

final class StoreRuns
{
    private const int LONGEST_NAME = 255;

    /**
     * @param  list<ActionMeasured>  $runs
     */
    public function execute(array $runs): void
    {
        ActionWatchRun::query()->insert(array_map(static fn (ActionMeasured $run): array => [
            'name' => Str::substr($run->name, 0, self::LONGEST_NAME),
            'is_over_limit' => $run->isOverLimit,
            'created_at' => $run->measuredAt,
            'is_failed' => $run->isFailed,
            'duration' => $run->duration,
            'queries' => $run->queries,
            'user_id' => $run->userId,
            'memory' => $run->memory,
        ], $runs));
    }
}
