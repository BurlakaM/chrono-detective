<?php

declare(strict_types=1);

namespace App\Player\Domain;

/** The database holds only the hash: the token is random and long, so sha256 is enough. */
final readonly class ApiToken
{
    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
