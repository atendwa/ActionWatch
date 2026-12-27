<?php

declare(strict_types=1);

use Atendwa\ActionWatch\ActionWatchPlugin;
use Atendwa\ActionWatch\Filament\Pages\ActionWatchPage;
use Atendwa\ActionWatch\Tests\Fixtures\OfficeCluster;
use Atendwa\ActionWatch\Tests\Fixtures\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('has a place without any setting', function (): void {
    expect(ActionWatchPage::getActiveNavigationIcon())->toBe('heroicon-o-chart-bar')
        ->and(ActionWatchPage::getNavigationIcon())->toBe('heroicon-o-chart-bar')
        ->and(ActionWatchPage::getNavigationLabel())->toBe('Action watch')
        ->and(ActionWatchPage::shouldRegisterNavigation())->toBeTrue()
        ->and(ActionWatchPage::getNavigationParentItem())->toBeNull()
        ->and(ActionWatchPage::getNavigationGroup())->toBeNull()
        ->and(ActionWatchPage::getNavigationSort())->toBeNull()
        ->and(ActionWatchPage::getSlug())->toBe('action-watch')
        ->and(ActionWatchPage::getCluster())->toBeNull();
});

it('takes its place from the config', function (): void {
    config()->set('action-watch.page', [
        'cluster' => OfficeCluster::class,
        'parent_item' => 'Settings',
        'navigation' => false,
        'group' => 'System',
        'label' => 'Speed',
        'slug' => 'speed',
        'sort' => 5,
    ]);

    expect(ActionWatchPage::getCluster())->toBe(OfficeCluster::class)
        ->and(ActionWatchPage::getNavigationParentItem())->toBe('Settings')
        ->and(ActionWatchPage::shouldRegisterNavigation())->toBeFalse()
        ->and(ActionWatchPage::getNavigationGroup())->toBe('System')
        ->and(ActionWatchPage::getNavigationLabel())->toBe('Speed')
        ->and(ActionWatchPage::getNavigationSort())->toBe(5)
        ->and(ActionWatchPage::getSlug())->toBe('speed');
});

it('takes its place from the plugin before the config, for its own panel only', function (): void {
    config()->set('action-watch.page.group', 'Config');

    Filament::setCurrentPanel('admin');
    expect(ActionWatchPage::getNavigationGroup())->toBe('Config')->and(ActionWatchPage::getCluster())->toBeNull();

    Filament::setCurrentPanel('placed');
    expect(ActionWatchPage::getActiveNavigationIcon())->toBe('heroicon-s-bolt')
        ->and(ActionWatchPage::getNavigationIcon())->toBe('heroicon-o-bolt')
        ->and(ActionWatchPage::getCluster())->toBe(OfficeCluster::class)
        ->and(ActionWatchPage::getNavigationGroup())->toBe('System')
        ->and(ActionWatchPage::getNavigationLabel())->toBe('Speed')
        ->and(ActionWatchPage::getNavigationSort())->toBe(5);
});

it('serves each panel its own address, from any panel', function (): void {
    Gate::define('viewActionWatch', fn (): bool => true);
    actingAs(User::query()->create(['name' => 'Ann']));

    foreach (['admin', 'placed'] as $current) {
        Filament::setCurrentPanel($current);

        expect(ActionWatchPage::getUrl(panel: 'admin'))->toEndWith('/admin/action-watch')
            ->and(ActionWatchPage::getUrl(panel: 'placed'))->toEndWith('/placed/office/speed');
    }

    get('/placed/office/speed')->assertOk()->assertSee('Speed');
    get('/placed/action-watch')->assertNotFound();
});

it('can go below another item, or stay out of the navigation', function (): void {
    $plugin = ActionWatchPlugin::make()->navigationParentItem('Settings')->registerNavigation(false);

    expect($plugin->placement('parent_item'))->toBe('Settings')->and($plugin->placement('navigation'))->toBeFalse();
});
