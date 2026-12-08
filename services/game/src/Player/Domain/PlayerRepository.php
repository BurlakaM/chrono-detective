<?php

declare(strict_types=1);

namespace App\Player\Domain;

interface PlayerRepository
{
    public function add(string $playerId, string $tokenHash): void;

    public function findIdByTokenHash(string $tokenHash): ?string;
}
