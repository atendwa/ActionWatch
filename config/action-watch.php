<?php

declare(strict_types=1);

use Filament\Support\Exceptions\Cancel;
use Filament\Support\Exceptions\Halt;
use Illuminate\Validation\ValidationException;

return [
    'enabled' => env('ACTION_WATCH_ENABLED'),

    'sample_rate' => (float) env('ACTION_WATCH_SAMPLE_RATE', 1),

    'watch' => [
        'filament' => env('ACTION_WATCH_FILAMENT', true),
        'livewire' => env('ACTION_WATCH_LIVEWIRE', true),
    ],

    'limits' => [
        'duration' => (int) env('ACTION_WATCH_MAX_DURATION', 1000),
        'queries' => (int) env('ACTION_WATCH_MAX_QUERIES', 30),
        'memory' => (int) env('ACTION_WATCH_MAX_MEMORY', 32),
    ],

    'overrides' => [],

    'ignore' => [
        'Atendwa\ActionWatch\Filament\*',
        'Atendwa\ActionWatch\Pulse\*',
        'Laravel\Pulse\*',
        'Filament\Livewire\*',
        '*::callMountedAction',
        '*::unmountAction',
        '*::mountAction',
    ],

    'ignore_exceptions' => [
        ValidationException::class,
        Cancel::class,
        Halt::class,
    ],

    'database' => env('ACTION_WATCH_DATABASE', true),

    'retention_days' => (int) env('ACTION_WATCH_RETENTION_DAYS', 30),

    'user' => [
        'store' => env('ACTION_WATCH_STORE_USER', true),
        'title_attribute' => 'name',
    ],

    'page' => [
        'navigation' => true,
        'cluster' => null,
        'group' => null,
        'parent_item' => null,
        'sort' => null,
        'label' => null,
        'icon' => 'heroicon-o-chart-bar',
        'active_icon' => null,
        'slug' => null,
    ],
];
