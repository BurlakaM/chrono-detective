<?php

declare(strict_types=1);

namespace App\Investigation\Application\Query;

use App\Investigation\Domain\CaseFiles;
use App\Investigation\Domain\Inspections;
use App\Investigation\Domain\InvestigationRepository;
use App\Investigation\Domain\Observation;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/** Лише те, що гравець уже оглянув. */
#[AsMessageHandler(bus: 'query.bus')]
final readonly class EvidenceHandler
{
    public function __construct(
        private InvestigationRepository $investigations,
        private CaseFiles $caseFiles,
        private Inspections $inspections,
    ) {
    }

    public function __invoke(EvidenceQuery $query): EvidenceView
    {
        $this->investigations->get($query->caseId, $query->playerId);
        $inspections = $this->inspections->of($query->caseId);

        $observations = [];
        foreach ($inspections as $inspection) {
            array_push($observations, ...$this->caseFiles->observationsAt($query->caseId, $inspection['locationId'], $inspection['hour']));
        }
        usort($observations, static fn (Observation $a, Observation $b): int => [$a->time, $a->personId] <=> [$b->time, $b->personId]);

        return new EvidenceView($inspections, $observations);
    }
}
