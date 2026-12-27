<?php

declare(strict_types=1);

use Atendwa\ActionWatch\Filament\Pages\ActionWatchPage;
use Atendwa\ActionWatch\Models\ActionWatchRun;
use Atendwa\ActionWatch\Tests\Fixtures\User;
use Illuminate\Support\Facades\Gate;
use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\travelTo;
use function Pest\Livewire\livewire;

/**
 * @param  array<string, mixed>  $values
 */
function run(string $name, array $values = []): ActionWatchRun
{
    return ActionWatchRun::query()->create([
        'name' => $name, 'duration' => 100, 'queries' => 2, 'memory' => 1_048_576, 'created_at' => now(), ...$values,
    ]);
}

beforeEach(function (): void {
    travelTo('2026-12-27 12:00:00');
    actingAs(User::query()->create(['name' => 'Ann <b>Bold</b>']));
});

it('is closed until somebody is allowed, except in the local environment', function (): void {
    get('/admin/action-watch')->assertForbidden();

    app()->detectEnvironment(fn (): string => 'local');
    get('/admin/action-watch')->assertOk()->assertSee('Action watch');
});

it('adds up the runs of each action', function (): void {
    Gate::define('viewActionWatch', fn (): bool => true);
    run('orders.approve', ['duration' => 100]);
    $latest = run('orders.approve', ['duration' => 1500, 'queries' => 40, 'is_failed' => true, 'is_over_limit' => true]);
    $other = run('orders.list');

    livewire(ActionWatchPage::class)
        ->assertCanSeeTableRecords([$latest, $other], inOrder: true)
        ->assertTableColumnStateSet('average_duration', 800, $latest)
        ->assertTableColumnStateSet('longest_duration', 1500, $latest)
        ->assertTableColumnStateSet('runs_over_limit', 1, $latest)
        ->assertTableColumnStateSet('most_queries', 40, $latest)
        ->assertTableColumnStateSet('failed_runs', 1, $latest)
        ->assertTableColumnStateSet('runs', 2, $latest)
        ->assertCountTableRecords(2)
        ->assertTableColumnFormattedStateSet('most_memory', '1.0 MB', $latest);
});

it('looks back as far as the chosen period', function (): void {
    Gate::define('viewActionWatch', fn (): bool => true);
    $edge = run('edge', ['created_at' => now()->subHours(24)]);
    $old = run('old', ['created_at' => now()->subHours(24)->subSecond()]);

    livewire(ActionWatchPage::class)
        ->assertCanSeeTableRecords([$edge])
        ->assertCanNotSeeTableRecords([$old])
        ->filterTable('period', 168)
        ->assertCanSeeTableRecords([$edge, $old]);
});

it('finds an action by its name', function (): void {
    Gate::define('viewActionWatch', fn (): bool => true);
    [$approve, $list] = [run('orders.approve'), run('orders.list')];

    livewire(ActionWatchPage::class)
        ->searchTable('approve')
        ->assertCanSeeTableRecords([$approve])
        ->assertCanNotSeeTableRecords([$list]);
});

it('shows who ran an action, as plain text', function (): void {
    Gate::define('viewActionWatch', fn (): bool => true);
    run('orders.approve', ['user_id' => (string) auth()->id(), 'duration' => 321, 'is_failed' => true]);
    $latest = run('orders.approve', ['duration' => 654]);
    run('orders.list', ['duration' => 987]);

    livewire(ActionWatchPage::class)
        ->mountTableAction('runs', $latest)
        ->assertMountedActionModalSee(['321', '654', '1.0 MB', 'Failed', 'Done', 'Nobody', 'Ann <b>Bold</b>'])
        ->assertMountedActionModalDontSee('987')
        ->assertMountedActionModalDontSeeHtml('<b>Bold</b>');
});
