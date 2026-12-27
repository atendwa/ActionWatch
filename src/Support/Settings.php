<?php

declare(strict_types=1);

namespace Atendwa\ActionWatch\Support;

use Illuminate\Support\Lottery;
use Illuminate\Support\Str;
use Throwable;

final class Settings
{
    public static function isEnabled(): bool
    {
        return (bool) (config('action-watch.enabled') ?? app()->isLocal());
    }

    public static function watches(string $source): bool
    {
        return (bool) config("action-watch.watch.{$source}");
    }

    public static function ignores(string $name): bool
    {
        return Str::is(self::strings('ignore'), $name);
    }

    public static function isInSample(): bool
    {
        return (bool) Lottery::odds(min(1.0, max(0.0, config()->float('action-watch.sample_rate'))))->choose();
    }

    public static function isNoFailure(Throwable $exception): bool
    {
        return collect(self::strings('ignore_exceptions'))->contains(fn (string $class): bool => $exception instanceof $class);
    }

    /**
     * @return list<string>
     */
    private static function strings(string $key): array
    {
        return array_values(array_filter(config()->array("action-watch.{$key}"), is_string(...)));
    }
}
