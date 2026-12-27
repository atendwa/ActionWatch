<?php

declare(strict_types=1);

arch('no debug leftovers')->expect(['dd', 'dump', 'ray', 'var_dump'])->not->toBeUsed();

arch('failures are thrown on the failing condition')
    ->expect(['throw_unless', 'abort_unless'])
    ->not->toBeUsed();

arch('env() is only read in config files')->expect('env')->not->toBeUsedIn('Atendwa\ActionWatch');

arch('strict types everywhere')->expect('Atendwa\ActionWatch')->toUseStrictTypes();

foreach (['Actions', 'Console', 'Events', 'Facades', 'Models', 'Queries', 'Support'] as $name) {
    arch("{$name} works without Filament, Livewire and Pulse")
        ->expect("Atendwa\\ActionWatch\\{$name}")
        ->not->toUse(['Filament', 'Livewire', 'Laravel\Pulse']);
}

arch('the package depends on nothing from an application')
    ->expect('Atendwa\ActionWatch')
    ->not->toUse(['Atendwa\Support', 'Atendwa\Filakit', 'App']);
