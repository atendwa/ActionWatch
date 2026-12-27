<?php

declare(strict_types=1);

use Atendwa\ActionWatch\Models\ActionWatchRun;
use function Pest\Laravel\travelTo;

beforeEach(function (): void {
    travelTo('2026-12-27 12:00:00');

    foreach (['fast' => 5, 'slow' => 2000, 'middle' => 300] as $name => $duration) {
        ActionWatchRun::query()->create([
            'name' => $name, 'duration' => $duration, 'queries' => 3, 'memory' => 2_097_152, 'created_at' => now()->subHours(2),
        ]);
    }
});

it('lists the slowest actions first', function (): void {
    $headers = ['Action', 'Runs', 'Average', 'Slowest', 'Most queries', 'Most memory', 'Over limit', 'Failed'];

    pending('action-watch:show', ['--limit' => 2])->assertSuccessful()->expectsTable($headers, [
        ['slow', 1, '2,000 ms', '2,000 ms', 3, '2.0 MB', 0, 0],
        ['middle', 1, '300 ms', '300 ms', 3, '2.0 MB', 0, 0],
    ]);
});

it('says so when nothing was measured', function (): void {
    pending('action-watch:show', ['--hours' => 1])->assertSuccessful()
        ->expectsOutputToContain('Nothing was measured in the last 1 hours.');
});

it('removes runs after the retention period, to the second', function (): void {
    ActionWatchRun::query()->where('name', 'fast')->update(['created_at' => now()->subDays(30)]);
    ActionWatchRun::query()->where('name', 'slow')->update(['created_at' => now()->subDays(30)->subSecond()]);

    pending('model:prune', ['--model' => [ActionWatchRun::class]])->assertSuccessful()->run();

    expect(ActionWatchRun::query()->orderBy('name')->pluck('name')->all())->toBe(['fast', 'middle']);
});
