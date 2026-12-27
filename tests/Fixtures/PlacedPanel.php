<?php

declare(strict_types=1);

namespace Atendwa\ActionWatch\Tests\Fixtures;

use Atendwa\ActionWatch\ActionWatchPlugin;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Override;

final class PlacedPanel extends PanelProvider
{
    #[Override]
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->middleware([StartSession::class, ShareErrorsFromSession::class])
            ->pages([OfficeCluster::class])
            ->path('placed')
            ->id('placed')
            ->plugin(ActionWatchPlugin::make()
                ->activeNavigationIcon('heroicon-s-bolt')
                ->navigationLabel(fn (): string => 'Speed')
                ->navigationIcon('heroicon-o-bolt')
                ->cluster(OfficeCluster::class)
                ->navigationGroup('System')
                ->navigationSort(5)
                ->slug('speed'));
    }
}
