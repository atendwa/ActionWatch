<?php

declare(strict_types=1);

use Atendwa\ActionWatch\Support\Limits;

it('is exceeded only above the limit', function (int $duration, int $queries, int $memory, bool $isExceeded): void {
    config()->set('action-watch.limits', ['duration' => 100, 'queries' => 5, 'memory' => 2]);

    expect(Limits::for('orders')->areExceeded($duration, $queries, $memory))->toBe($isExceeded);
})->with([
    'all at the limit' => [100, 5, 2_097_152, false],
    'time' => [101, 5, 2_097_152, true],
    'queries' => [100, 6, 2_097_152, true],
    'memory' => [100, 5, 2_097_153, true],
]);

it('has no limit where none is set', function (): void {
    config()->set('action-watch.limits', ['duration' => null]);

    expect(Limits::for('orders')->areExceeded(PHP_INT_MAX, 999, 1))->toBeFalse();
});

it('takes the first override that matches, and the other limits from the defaults', function (): void {
    config()->set('action-watch.limits', ['duration' => 100, 'queries' => 5, 'memory' => 2]);
    config()->set('action-watch.overrides', ['reports.*' => ['duration' => 900], 'reports.daily' => ['duration' => 1]]);

    expect(Limits::for('reports.daily'))->duration->toBe(900)->queries->toBe(5)
        ->and(Limits::for('orders')->duration)->toBe(100);
});
