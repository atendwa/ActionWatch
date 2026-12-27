<?php

declare(strict_types=1);

namespace Atendwa\ActionWatch\Filament\Concerns;

use Atendwa\ActionWatch\ActionWatchPlugin;
use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Pages\PageConfiguration;
use Filament\Panel;
use UnitEnum;

trait HasActionWatchNavigation
{
    public static function getCluster(): ?string
    {
        $cluster = self::placement('cluster');

        return is_string($cluster) && is_subclass_of($cluster, Cluster::class) ? $cluster : null;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        $group = self::placement('group');

        return is_string($group) || $group instanceof UnitEnum ? $group : null;
    }

    public static function getNavigationParentItem(): ?string
    {
        $item = self::placement('parent_item');

        return is_string($item) ? $item : null;
    }

    public static function getNavigationSort(): ?int
    {
        $sort = self::placement('sort');

        return is_int($sort) ? $sort : null;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) (self::placement('navigation') ?? true);
    }

    public static function getNavigationLabel(): string
    {
        $label = self::placement('label');

        return is_string($label) ? $label : 'Action watch';
    }

    public static function getNavigationIcon(): string|BackedEnum|null
    {
        $icon = self::placement('icon');

        return is_string($icon) || $icon instanceof BackedEnum ? $icon : null;
    }

    public static function getActiveNavigationIcon(): string|BackedEnum|null
    {
        $icon = self::placement('active_icon');

        return is_string($icon) || $icon instanceof BackedEnum ? $icon : self::getNavigationIcon();
    }

    public static function getSlug(?Panel $panel = null): string
    {
        $slug = $panel instanceof Panel
            ? ActionWatchPlugin::whileOn($panel, fn (): mixed => self::placement('slug'))
            : self::placement('slug');

        return is_string($slug) ? $slug : 'action-watch';
    }

    public static function getRouteName(?Panel $panel = null): string
    {
        return $panel instanceof Panel
            ? ActionWatchPlugin::whileOn($panel, fn (): string => parent::getRouteName($panel))
            : parent::getRouteName();
    }

    public static function registerRoutes(Panel $panel, ?PageConfiguration $configuration = null): void
    {
        ActionWatchPlugin::whileOn($panel, function () use ($panel, $configuration): void {
            parent::registerRoutes($panel, $configuration);
        });
    }

    private static function placement(string $key): mixed
    {
        return ActionWatchPlugin::current()?->placement($key) ?? config("action-watch.page.{$key}");
    }
}
