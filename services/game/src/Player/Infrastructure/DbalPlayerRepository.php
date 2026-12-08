<?php

declare(strict_types=1);

namespace App\Player\Infrastructure;

use App\Player\Domain\PlayerRepository;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(PlayerRepository::class)]
final readonly class DbalPlayerRepository implements PlayerRepository
{
    public function __construct(private Connection $connection)
    {
    }

    public function add(string $playerId, string $tokenHash): void
    {
        $this->connection->insert('players', ['id' => $playerId, 'token_hash' => $tokenHash]);
    }

    public function findIdByTokenHash(string $tokenHash): ?string
    {
        $id = $this->connection->fetchOne('SELECT id FROM players WHERE token_hash = :hash', ['hash' => $tokenHash]);

        return \is_string($id) ? $id : null;
    }
}
