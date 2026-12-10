<?php

declare(strict_types=1);

namespace App\Investigation\Application\Command;

use App\Investigation\Domain\CaseFiles;
use App\Investigation\Domain\InvestigationRepository;
use App\Investigation\Domain\RuleViolation;
use App\Investigation\Domain\TruthOracle;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final readonly class AccuseHandler
{
    public function __construct(
        private InvestigationRepository $investigations,
        private CaseFiles $caseFiles,
        private TruthOracle $oracle,
    ) {
    }

    public function __invoke(AccuseCommand $command): void
    {
        // The row is locked, so two simultaneous accusations cannot both pass.
        $investigation = $this->investigations->getForUpdate($command->caseId, $command->playerId);
        $investigation->assertOpen();
        ($this->caseFiles->find($command->caseId) ?? throw RuleViolation::notReady())
            ->assertCanAccuse($command->personId);

        $investigation->accuse($command->personId, $this->oracle->isCulprit($command->caseId, $command->personId));
        $this->investigations->save($investigation);
    }
}
