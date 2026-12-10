<?php

declare(strict_types=1);

namespace App\Investigation\Application\Command;

use App\Investigation\Domain\Branch;
use App\Investigation\Domain\Branches;
use App\Investigation\Domain\CaseFiles;
use App\Investigation\Domain\Investigation;
use App\Investigation\Domain\InvestigationRepository;
use App\Investigation\Domain\RuleViolation;
use App\Shared\Application\Messaging\Outbox;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final readonly class CreateBranchHandler
{
    public function __construct(
        private InvestigationRepository $investigations,
        private CaseFiles $caseFiles,
        private Branches $branches,
        private Outbox $outbox,
    ) {
    }

    public function __invoke(CreateBranchCommand $command): void
    {
        // Lock the case so that two parallel requests cannot get around the branch limit.
        $this->investigations->getForUpdate($command->caseId, $command->playerId)->assertOpen();
        $file = $this->caseFiles->find($command->caseId) ?? throw RuleViolation::notReady();
        $file->assertCanIntervene($command->personId, $command->locationId, $command->time);
        if (\count($this->branches->of($command->caseId)) >= Investigation::MAX_BRANCHES) {
            throw RuleViolation::noBranchesLeft();
        }

        $this->branches->add(new Branch($command->branchId, $command->caseId, $command->personId, $command->locationId, $command->time, false));
        $this->outbox->add('game.intervention_requested.v1', $command->caseId, [
            'branchId' => $command->branchId,
            'personId' => $command->personId,
            'locationId' => $command->locationId,
            'time' => $command->time,
        ]);
    }
}
