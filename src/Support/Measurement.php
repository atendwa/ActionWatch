<?php

declare(strict_types=1);

namespace Atendwa\ActionWatch\Support;

final class Measurement
{
    private int $highestMemory = 0;

    public function __construct(
        public readonly string $name,
        private readonly int $startedAt,
        private readonly int $memoryAtStart,
        private readonly int $queriesAtStart,
    ) {}

    public function noteMemory(int $bytes): void
    {
        $this->highestMemory = max($this->highestMemory, $bytes);
    }

    public function milliseconds(int $now): int
    {
        return (int) round(($now - $this->startedAt) / 1_000_000);
    }

    public function queries(int $total): int
    {
        return $total - $this->queriesAtStart;
    }

    public function memory(): int
    {
        return max(0, $this->highestMemory - $this->memoryAtStart);
    }
}
