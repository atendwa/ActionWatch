<?php

declare(strict_types=1);

use Atendwa\ActionWatch\Events\ActionMeasured;
use Atendwa\ActionWatch\Facades\ActionWatch;
use Atendwa\ActionWatch\Models\ActionWatchRun;
use Atendwa\ActionWatch\Support\Watcher;
use Atendwa\ActionWatch\Tests\Fixtures\User;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use function Pest\Laravel\actingAs;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

function storedRun(string $name): ActionWatchRun
{
    app(Watcher::class)->flush();

    return ActionWatchRun::query()->where('name', $name)->sole();
}

it('gives back what the action returns, and stores its figures', function (): void {
    $user = User::query()->create(['name' => 'Ann']);
    actingAs($user);

    $result = ActionWatch::measure('orders.approve', function (): string {
        User::query()->count();
        usleep(20_000);

        return 'approved';
    });

    $run = storedRun('orders.approve');

    expect($result)->toBe('approved')
        ->and($run->duration)->toBeGreaterThanOrEqual(20)->toBeLessThan(1000)
        ->and($run->user?->getAttribute('name'))->toBe('Ann')
        ->and($run->is_over_limit)->toBeFalse()
        ->and($run->is_failed)->toBeFalse()
        ->and($run->queries)->toBe(1);
});

it('names an object after its class', function (): void {
    ActionWatch::measure(new User, fn (): bool => true);

    expect(storedRun(User::class)->queries)->toBe(0);
});

it('counts the queries of every connection, and leaves the query log alone', function (): void {
    config()->set('database.connections.second', ['driver' => 'sqlite', 'database' => ':memory:']);
    DB::enableQueryLog();
    User::query()->count();

    ActionWatch::measure('two databases', function (): void {
        DB::connection('second')->select('select 1');
        User::query()->count();
    });

    expect(DB::getQueryLog())->toHaveCount(2)->and(storedRun('two databases')->queries)->toBe(2);
});

it('keeps an action inside another apart from it', function (): void {
    ActionWatch::measure('outer', function (): void {
        User::query()->count();
        ActionWatch::measure('inner', fn (): int => User::query()->count());
        User::query()->count();
    });

    expect(storedRun('outer')->queries)->toBe(3)->and(storedRun('inner')->queries)->toBe(1);
});

it('measures the memory of the action, not of what ran before it', function (): void {
    $before = str_repeat('x', 40_000_000);
    unset($before);

    ActionWatch::measure('small', fn (): int => 1);
    ActionWatch::measure('outer', function (): void {
        ActionWatch::measure('large', fn (): int => mb_strlen(str_repeat('x', 20_000_000)));
        ActionWatch::measure('small inside', fn (): int => 1);
    });

    expect(storedRun('small')->memory)->toBeLessThan(5_000_000)
        ->and(storedRun('small inside')->memory)->toBeLessThan(5_000_000)
        ->and(storedRun('large')->memory)->toBeGreaterThan(19_000_000)->toBeLessThan(30_000_000)
        ->and(storedRun('outer')->memory)->toBeGreaterThan(19_000_000)->toBeLessThan(30_000_000);
});

it('stores a failure and passes the exception on', function (): void {
    expect(fn (): mixed => ActionWatch::measure('broken', fn (): never => throw new RuntimeException('No.')))
        ->toThrow(RuntimeException::class, 'No.')
        ->and(storedRun('broken')->is_failed)->toBeTrue();
});

it('stores nothing when validation stops the action', function (): void {
    expect(fn (): mixed => ActionWatch::measure('refused', fn (): never => throw ValidationException::withMessages(['a' => 'b'])))
        ->toThrow(ValidationException::class);

    app(Watcher::class)->flush();

    expect(ActionWatchRun::query()->count())->toBe(0);
});

it('only runs the action when it is turned off', function (): void {
    config()->set('action-watch.enabled', false);

    expect(ActionWatch::measure('off', fn (): int => 7))->toBe(7);
    app(Watcher::class)->flush();

    expect(ActionWatchRun::query()->count())->toBe(0);
});

it('is on by default in the local environment only', function (string $environment, int $runs): void {
    config()->set('action-watch.enabled');
    app()->detectEnvironment(fn (): string => $environment);

    ActionWatch::measure('default', fn (): int => 1);
    app(Watcher::class)->flush();

    expect(ActionWatchRun::query()->count())->toBe($runs);
})->with([['local', 1], ['production', 0], ['staging', 0]]);

it('stores nothing outside the sample', function (): void {
    config()->set('action-watch.sample_rate', 0.0);

    ActionWatch::measure('skipped', fn (): int => 1);
    app(Watcher::class)->flush();

    expect(ActionWatchRun::query()->count())->toBe(0);
});

it('leaves the user out when asked to', function (): void {
    config()->set('action-watch.user.store', false);
    actingAs(User::query()->create(['name' => 'Ann']));

    ActionWatch::measure('private', fn (): int => 1);

    expect(storedRun('private')->user_id)->toBeNull();
});

it('marks a run over the limit of its own action', function (): void {
    config()->set('action-watch.overrides', ['reports.*' => ['queries' => 0]]);

    ActionWatch::measure('reports.monthly', fn (): int => User::query()->count());
    ActionWatch::measure('orders.list', fn (): int => User::query()->count());

    expect(storedRun('reports.monthly')->is_over_limit)->toBeTrue()
        ->and(storedRun('orders.list')->is_over_limit)->toBeFalse();
});

it('tells the application about each run, without the database too', function (): void {
    config()->set('action-watch.database', false);
    Event::fake([ActionMeasured::class]);

    ActionWatch::measure('announced', fn (): int => User::query()->count());
    app(Watcher::class)->flush();

    Event::assertDispatched(fn (ActionMeasured $run): bool => $run->name === 'announced' && $run->queries === 1);
    expect(ActionWatchRun::query()->count())->toBe(0);
});

it('never breaks the action when a listener or the table is broken', function (): void {
    Exceptions::fake();
    Event::listen(ActionMeasured::class, fn (): never => throw new LogicException('Broken listener.'));
    Schema::drop('action_watch_runs');

    expect(ActionWatch::measure('safe', fn (): string => 'done'))->toBe('done');
    app(Watcher::class)->flush();

    Exceptions::assertReportedCount(2);
});

it('stores in between when much is measured, and does not count that as a query of the action', function (): void {
    ActionWatch::measure('import', function (): void {
        foreach (range(1, 100) as $row) {
            ActionWatch::measure('import row', fn (): int => $row);
        }

        expect(ActionWatchRun::query()->where('name', 'import row')->count())->toBe(100);
    });

    expect(storedRun('import')->queries)->toBe(1);
});

it('stores the runs when a command ends', function (): void {
    Artisan::command('orders:close', function (): void {
        ActionWatch::measure('orders.close', fn (): int => 1);
    });

    pending('orders:close')->assertSuccessful()->run();
    event(new CommandFinished('orders:close', new ArrayInput([]), new NullOutput, 0));

    expect(ActionWatchRun::query()->pluck('name')->all())->toBe(['orders.close']);
});

it('cuts a name that is too long', function (): void {
    ActionWatch::measure(str_repeat('é', 300), fn (): int => 1);
    app(Watcher::class)->flush();

    expect(mb_strlen(ActionWatchRun::query()->sole()->name))->toBe(255);
});
