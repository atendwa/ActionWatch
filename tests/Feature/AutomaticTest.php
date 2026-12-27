<?php

declare(strict_types=1);

use Atendwa\ActionWatch\Models\ActionWatchRun;
use Atendwa\ActionWatch\Support\Watcher;
use Atendwa\ActionWatch\Tests\Fixtures\OrdersPage;
use Atendwa\ActionWatch\Tests\Fixtures\User;
use function Pest\Laravel\actingAs;
use function Pest\Livewire\livewire;

/**
 * @return array<string, array{int, bool}>
 */
function storedRuns(): array
{
    app(Watcher::class)->flush();

    return ActionWatchRun::query()->orderBy('id')->get()
        ->mapWithKeys(fn (ActionWatchRun $run): array => [$run->name => [$run->queries, $run->is_failed]])
        ->all();
}

beforeEach(function (): void {
    config()->push('action-watch.ignore', '*ForTesting');
    actingAs(User::query()->create(['name' => 'Ann']));
});

it('measures a Filament action by itself', function (): void {
    livewire(OrdersPage::class)->callAction('approve');

    expect(storedRuns())->toBe([OrdersPage::class . '@approve' => [2, false]]);
});

it('measures an action with a form once, and only after the form is valid', function (): void {
    livewire(OrdersPage::class)->callAction('rename', data: ['name' => ''])->assertHasActionErrors(['name']);
    expect(storedRuns())->toBe([]);

    livewire(OrdersPage::class)->callAction('rename', data: ['name' => 'Ben']);
    expect(storedRuns())->toBe([OrdersPage::class . '@rename' => [1, false]]);
});

it('keeps code measured inside a Filament action', function (): void {
    livewire(OrdersPage::class)->callAction('nested');

    expect(storedRuns())->toBe(['inner' => [1, false], OrdersPage::class . '@nested' => [1, false]]);
});

it('stores an action that throws or reports failure as failed', function (): void {
    expect(fn () => livewire(OrdersPage::class)->callAction('explode'))->toThrow(RuntimeException::class, 'The action broke.');
    livewire(OrdersPage::class)->callAction('fail');

    expect(storedRuns())->toBe([OrdersPage::class . '@explode' => [0, true], OrdersPage::class . '@fail' => [0, true]]);
});

it('stores nothing for an action that is halted or refused, and measures the next one', function (): void {
    livewire(OrdersPage::class)->callAction('halt');
    livewire(OrdersPage::class)->callAction('refuse');
    livewire(OrdersPage::class)->callAction('approve');

    expect(storedRuns())->toBe([OrdersPage::class . '@approve' => [2, false]]);
});

it('measures a Livewire method', function (): void {
    livewire(OrdersPage::class)->call('reload')->call('refuse');
    expect(fn () => livewire(OrdersPage::class)->call('explode'))->toThrow(RuntimeException::class, 'The method broke.');

    expect(storedRuns())->toBe([OrdersPage::class . '::reload' => [1, false], OrdersPage::class . '::explode' => [0, true]]);
});

it('leaves out what the config ignores', function (): void {
    config()->set('action-watch.ignore', [OrdersPage::class . '*']);

    livewire(OrdersPage::class)->call('reload')->callAction('approve');

    expect(storedRuns())->toBe([]);
});
