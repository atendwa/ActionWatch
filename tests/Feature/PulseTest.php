<?php

declare(strict_types=1);

use Atendwa\ActionWatch\Facades\ActionWatch;
use Atendwa\ActionWatch\Pulse\ActionRecorder;
use Atendwa\ActionWatch\Pulse\ActionsCard;
use Atendwa\ActionWatch\Tests\Fixtures\User;
use Laravel\Pulse\Facades\Pulse;
use Livewire\Livewire;
use function Pest\Livewire\livewire;

beforeEach(function (): void {
    Livewire::withoutLazyLoading();
    Pulse::startRecording();
});

it('shows the measured actions on the Pulse card', function (): void {
    config()->set('action-watch.database', false);

    ActionWatch::measure('orders.approve', function (): void {
        foreach (range(1, 12) as $query) {
            User::query()->count();
        }
    });
    rescue(fn (): mixed => ActionWatch::measure('orders.approve', fn (): never => throw new RuntimeException), report: false);
    ActionWatch::measure('<script>alert(1)</script>', fn (): int => 1);
    Pulse::ingest();

    livewire(ActionsCard::class)
        ->assertSeeText('orders.approve')
        ->assertSeeText('1 failed')
        ->assertSeeText('12')
        ->assertDontSeeHtml('<script>alert(1)</script>');
});

it('can be sorted', function (string $order, string $first): void {
    foreach (['slow' => [900, 100], 'steady' => [600], 'often' => [10, 10, 10]] as $name => $durations) {
        foreach ($durations as $duration) {
            Pulse::record('action_watch_duration', $name, $duration)->avg()->max()->count();
        }
    }
    Pulse::ingest();

    livewire(ActionsCard::class)->set('orderBy', $order)->assertSeeInOrder([$first . '-row', '-row', '-row'], escape: false);
})->with([['slowest', 'slow'], ['average', 'steady'], ['count', 'often'], ['nonsense', 'slow']]);

it('says so when nothing was measured', function (): void {
    livewire(ActionsCard::class)->assertSee('No results');
});

it('leaves out what the recorder ignores', function (): void {
    config()->set('pulse.recorders.' . ActionRecorder::class . '.ignore', ['/^internal/']);

    ActionWatch::measure('internal.sync', fn (): int => 1);
    Pulse::ingest();

    livewire(ActionsCard::class)->assertDontSee('internal.sync');
});
