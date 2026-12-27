<?php

declare(strict_types=1);

namespace Atendwa\ActionWatch\Support;

use Illuminate\Support\Str;

final readonly class Limits
{
    private function __construct(public int $duration, public int $queries, public int $megabytes) {}

    public static function for(string $name): self
    {
        $limits = [
            ...config()->array('action-watch.limits'),
            ...self::overridesFor($name),
        ];

        return new self(
            self::whole($limits['duration'] ?? null),
            self::whole($limits['queries'] ?? null),
            self::whole($limits['memory'] ?? null),
        );
    }

    public function areExceeded(int $duration, int $queries, int $memory): bool
    {
        return $duration > $this->duration
            || $queries > $this->queries
            || $memory > $this->megabytes * Megabytes::BYTES;
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function overridesFor(string $name): array
    {
        foreach (config()->array('action-watch.overrides') as $pattern => $limits) {
            if (is_array($limits) && Str::is((string) $pattern, $name)) {
                return $limits;
            }
        }

        return [];
    }

    private static function whole(mixed $limit): int
    {
        return is_numeric($limit) ? (int) $limit : PHP_INT_MAX;
    }
}
