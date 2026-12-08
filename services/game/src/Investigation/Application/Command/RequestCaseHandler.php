<?php

declare(strict_types=1);

namespace App\Investigation\Application\Command;

use App\Investigation\Domain\Investigation;
use App\Investigation\Domain\InvestigationRepository;
use App\Shared\Application\Messaging\Outbox;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final readonly class RequestCaseHandler
{
    public function __construct(
        private InvestigationRepository $investigations,
        private Outbox $outbox,
    ) {
    }

    public function __invoke(RequestCaseCommand $command): void
    {
        $this->investigations->add(Investigation::request($command->caseId, $command->playerId));
        $this->outbox->add('game.case_requested.v1', $command->caseId, [
            'scenarioId' => $command->scenarioId,
            'seed' => $command->seed,
        ]);
    }
}
