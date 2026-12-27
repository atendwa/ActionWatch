<?php

declare(strict_types=1);

namespace Atendwa\ActionWatch\Facades;

use Atendwa\ActionWatch\Support\Watcher;
use Closure;
use Illuminate\Support\Facades\Facade;
use Override;

/**
 * @method static mixed measure(string|object $action, Closure $callback)
 *
 * @see Watcher
 */
final class ActionWatch extends Facade
{
    #[Override]
    protected static function getFacadeAccessor(): string
    {
        return Watcher::class;
    }
}
