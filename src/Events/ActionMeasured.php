<?php

declare(strict_types=1);

namespace Atendwa\ActionWatch\Events;

use Carbon\CarbonImmutable;

final readonly class ActionMeasured
{
    public function __construct(
        public string $name,
        public int $duration,
        public int $queries,
        public int $memory,
        public bool $isFailed,
        public bool $isOverLimit,
        public ?string $userId,
        public CarbonImmutable $measuredAt,
    ) {}
}
