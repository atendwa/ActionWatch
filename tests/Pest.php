<?php

declare(strict_types=1);

use Atendwa\ActionWatch\Tests\TestCase;
use Illuminate\Testing\PendingCommand;
use function Pest\Laravel\artisan;

pest()->extend(TestCase::class)->group('feature')->in('Feature');
pest()->group('arch')->in('Arch');

/**
 * @param  array<string, mixed>  $parameters
 */
function pending(string $command, array $parameters = []): PendingCommand
{
    $pending = artisan($command, $parameters);

    return $pending instanceof PendingCommand ? $pending : throw new LogicException('Expected a pending command.');
}
