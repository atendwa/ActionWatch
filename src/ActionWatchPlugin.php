<?php

declare(strict_types=1);

namespace Atendwa\ActionWatch;

use Atendwa\ActionWatch\Filament\Pages\ActionWatchPage;
use BackedEnum;
use Closure;
use Filament\Clusters\Cluster;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Panel;
use UnitEnum;

final class ActionWatchPlugin implements Plugin
{
    private const string ID = 'action-watch';

    private static ?self $active = null;

    /**
     * @var array<string, mixed>
     */
    private array $placement = [];

    public static function make(): self
    {
        return new self;
    }

    public static function current(): ?self
    {
        return self::$active ?? self::on(Filament::getCurrentOrDefaultPanel());
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     *
     * @return TResult
     */
    public static function whileOn(Panel $panel, Closure $callback): mixed
    {
        return self::activate(self::on($panel), $callback);
    }

    /**
     * @param  class-string<Cluster>  $cluster
     */
    public function cluster(string $cluster): self
    {
        return $this->place('cluster', $cluster);
    }

    public function navigationGroup(string|UnitEnum|Closure $group): self
    {
        return $this->place('group', $group);
    }

    public function navigationParentItem(string|Closure $item): self
    {
        return $this->place('parent_item', $item);
    }

    public function navigationSort(int|Closure $sort): self
    {
        return $this->place('sort', $sort);
    }

    public function registerNavigation(bool|Closure $condition = true): self
    {
        return $this->place('navigation', $condition);
    }

    public function navigationLabel(string|Closure $label): self
    {
        return $this->place('label', $label);
    }

    public function navigationIcon(string|BackedEnum|Closure $icon): self
    {
        return $this->place('icon', $icon);
    }

    public function activeNavigationIcon(string|BackedEnum|Closure $icon): self
    {
        return $this->place('active_icon', $icon);
    }

    public function slug(string $slug): self
    {
        return $this->place('slug', $slug);
    }

    public function placement(string $key): mixed
    {
        return value($this->placement[$key] ?? null);
    }

    public function getId(): string
    {
        return self::ID;
    }

    public function register(Panel $panel): void
    {
        when(config('action-watch.database'), fn (): mixed => self::activate($this, fn (): Panel => $panel->pages([ActionWatchPage::class])));
    }

    public function boot(Panel $panel): void {}

    private static function on(?Panel $panel): ?self
    {
        $plugin = $panel?->hasPlugin(self::ID) ? $panel->getPlugin(self::ID) : null;

        return $plugin instanceof self ? $plugin : null;
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     *
     * @return TResult
     */
    private static function activate(?self $plugin, Closure $callback): mixed
    {
        $previous = self::$active;
        self::$active = $plugin;

        try {
            return $callback();
        } finally {
            self::$active = $previous;
        }
    }

    private function place(string $key, mixed $value): self
    {
        $this->placement[$key] = $value;

        return $this;
    }
}
