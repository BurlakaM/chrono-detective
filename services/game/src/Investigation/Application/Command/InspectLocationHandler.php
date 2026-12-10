<?php

declare(strict_types=1);

namespace App\Investigation\Application\Command;

use App\Investigation\Domain\Branches;
use App\Investigation\Domain\CaseFiles;
use App\Investigation\Domain\Inspections;
use App\Investigation\Domain\InvestigationRepository;
use App\Investigation\Domain\RuleViolation;
use App\Investigation\Domain\UnknownSubject;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final readonly class InspectLocationHandler
{
    public function __construct(
        private InvestigationRepository $investigations,
        private CaseFiles $caseFiles,
        private Inspections $inspections,
        private Branches $branches,
    ) {
    }

    public function __invoke(InspectLocationCommand $command): void
    {
        $investigation = $this->investigations->getForUpdate($command->caseId, $command->playerId);
        $investigation->assertOpen();
        $file = $this->caseFiles->find($command->caseId) ?? throw RuleViolation::notReady();
        $file->assertCanInspect($command->locationId, $command->hour);

        // A branch has its own inspections, but the inspection budget is shared with the case.
        $subjectId = $command->caseId;
        if ($command->branchId !== null) {
            $branch = $this->branches->find($command->caseId, $command->branchId);
            $subjectId = $branch?->ready === true ? $branch->id : throw UnknownSubject::branch($command->branchId);
        }

        $seen = $this->inspections->has($subjectId, $command->locationId, $command->hour);
        $investigation->inspect($seen);
        if (!$seen) {
            $this->inspections->add($subjectId, $command->locationId, $command->hour);
            $this->investigations->save($investigation);
        }
    }
}
