<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Plain tokens are sent by email; only their SHA-256 hash is stored.
 */
class Token
{
    /** @return array{0: string, 1: string} [plain, hash] */
    public static function make(): array
    {
        $plain = Str::random(64);

        return [$plain, self::hash($plain)];
    }

    public static function hash(string $plain): string
    {
        return hash('sha256', $plain);
    }
}
