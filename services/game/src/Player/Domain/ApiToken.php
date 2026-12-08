<?php

declare(strict_types=1);

namespace App\Player\Domain;

/** У базі лежить лише хеш: токен випадковий і довгий, тому sha256 достатньо. */
final readonly class ApiToken
{
    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
