<?php

declare(strict_types=1);

namespace App\Player\Ui;

use App\Player\Application\RegisterPlayerCommand;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

final readonly class RegisterPlayerController
{
    public function __construct(
        #[Autowire(service: 'command.bus')]
        private MessageBusInterface $commandBus,
        #[Autowire(env: 'CELL_ID')]
        private string $cellId,
    ) {
    }

    #[Route('/api/v1/players', methods: ['POST'])]
    public function __invoke(): JsonResponse
    {
        $playerId = Uuid::v7()->toRfc4122();
        // The prefix names the player's cell: the gateway routes all of their requests by it.
        $token = $this->cellId.'.'.bin2hex(random_bytes(32));
        $this->commandBus->dispatch(new RegisterPlayerCommand($playerId, $token));

        return new JsonResponse(['playerId' => $playerId, 'token' => $token], Response::HTTP_CREATED);
    }
}
