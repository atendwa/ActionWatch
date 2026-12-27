<?php

declare(strict_types=1);

namespace Atendwa\ActionWatch\Tests\Fixtures;

use Atendwa\ActionWatch\ActionWatchPlugin;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Override;

final class TestPanel extends PanelProvider
{
    #[Override]
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->middleware([StartSession::class, ShareErrorsFromSession::class])
            ->plugin(ActionWatchPlugin::make())
            ->pages([OrdersPage::class])
            ->path('admin')
            ->id('admin')
            ->default();
    }
}
