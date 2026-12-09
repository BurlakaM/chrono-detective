<?php

declare(strict_types=1);

namespace App\Investigation\Application\Query;

use App\Investigation\Domain\Branches;
use App\Investigation\Domain\Investigation;
use App\Investigation\Domain\InvestigationRepository;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final readonly class BranchesHandler
{
    public function __construct(
        private InvestigationRepository $investigations,
        private Branches $branches,
    ) {
    }

    public function __invoke(BranchesQuery $query): BranchesView
    {
        $this->investigations->get($query->caseId, $query->playerId);
        $branches = $this->branches->of($query->caseId);

        return new BranchesView($branches, max(0, Investigation::MAX_BRANCHES - \count($branches)));
    }
}
