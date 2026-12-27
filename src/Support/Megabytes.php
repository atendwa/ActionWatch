<?php

declare(strict_types=1);

namespace Atendwa\ActionWatch\Support;

final class Megabytes
{
    public const int BYTES = 1_048_576;

    public static function format(mixed $bytes): string
    {
        return number_format((is_numeric($bytes) ? (float) $bytes : 0.0) / self::BYTES, 1) . ' MB';
    }
}
