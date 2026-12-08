<?php

declare(strict_types=1);

namespace App\Investigation\Application\Query;

use App\Investigation\Domain\CaseFiles;
use App\Investigation\Domain\InvestigationRepository;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final readonly class InvestigationHandler
{
    public function __construct(
        private InvestigationRepository $investigations,
        private CaseFiles $caseFiles,
    ) {
    }

    public function __invoke(InvestigationQuery $query): InvestigationView
    {
        $investigation = $this->investigations->get($query->caseId, $query->playerId);

        return new InvestigationView(
            $investigation->id,
            $investigation->status()->value,
            $investigation->inspectionsLeft(),
            $investigation->accusedId(),
            $this->caseFiles->find($query->caseId),
        );
    }
}
