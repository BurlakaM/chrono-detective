<?php

declare(strict_types=1);

namespace App\Investigation\Application\Query;

use App\Investigation\Domain\Branches;
use App\Investigation\Domain\CaseFiles;
use App\Investigation\Domain\Inspections;
use App\Investigation\Domain\InvestigationRepository;
use App\Investigation\Domain\Observation;
use App\Investigation\Domain\UnknownSubject;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/** Only what the player has already inspected. */
#[AsMessageHandler(bus: 'query.bus')]
final readonly class EvidenceHandler
{
    public function __construct(
        private InvestigationRepository $investigations,
        private CaseFiles $caseFiles,
        private Inspections $inspections,
        private Branches $branches,
    ) {
    }

    public function __invoke(EvidenceQuery $query): EvidenceView
    {
        $this->investigations->get($query->caseId, $query->playerId);
        $subjectId = $query->caseId;
        if ($query->branchId !== null) {
            $subjectId = $this->branches->find($query->caseId, $query->branchId)->id ?? throw UnknownSubject::branch($query->branchId);
        }
        $inspections = $this->inspections->of($subjectId);

        $observations = [];
        foreach ($inspections as $inspection) {
            array_push($observations, ...$this->caseFiles->observationsAt($subjectId, $inspection['locationId'], $inspection['hour']));
        }
        usort($observations, static fn (Observation $a, Observation $b): int => [$a->time, $a->personId] <=> [$b->time, $b->personId]);

        return new EvidenceView($inspections, $observations);
    }
}
