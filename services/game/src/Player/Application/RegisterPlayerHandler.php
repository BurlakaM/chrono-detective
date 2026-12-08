<?php

declare(strict_types=1);

namespace App\Player\Application;

use App\Player\Domain\ApiToken;
use App\Player\Domain\PlayerRepository;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final readonly class RegisterPlayerHandler
{
    public function __construct(private PlayerRepository $players)
    {
    }

    public function __invoke(RegisterPlayerCommand $command): void
    {
        $this->players->add($command->playerId, ApiToken::hash($command->token));
    }
}
