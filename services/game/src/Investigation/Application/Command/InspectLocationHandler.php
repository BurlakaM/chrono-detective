<?php

declare(strict_types=1);

namespace App\Investigation\Application\Command;

use App\Investigation\Domain\CaseFiles;
use App\Investigation\Domain\Inspections;
use App\Investigation\Domain\InvestigationRepository;
use App\Investigation\Domain\RuleViolation;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final readonly class InspectLocationHandler
{
    public function __construct(
        private InvestigationRepository $investigations,
        private CaseFiles $caseFiles,
        private Inspections $inspections,
    ) {
    }

    public function __invoke(InspectLocationCommand $command): void
    {
        $investigation = $this->investigations->getForUpdate($command->caseId, $command->playerId);
        $investigation->assertOpen();
        $file = $this->caseFiles->find($command->caseId) ?? throw RuleViolation::notReady();
        $file->assertCanInspect($command->locationId, $command->hour);

        $seen = $this->inspections->has($command->caseId, $command->locationId, $command->hour);
        $investigation->inspect($seen);
        if (!$seen) {
            $this->inspections->add($command->caseId, $command->locationId, $command->hour);
            $this->investigations->save($investigation);
        }
    }
}
