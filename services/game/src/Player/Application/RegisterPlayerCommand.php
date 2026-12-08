<?php

declare(strict_types=1);

namespace App\Player\Application;

final readonly class RegisterPlayerCommand
{
    public function __construct(
        public string $playerId,
        #[\SensitiveParameter]
        public string $token,
    ) {
    }
}
