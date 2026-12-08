<?php

declare(strict_types=1);

namespace App\Simulation\Application\Query\AccusationVerdict;

use App\Simulation\Domain\CaseId;
use App\Simulation\Domain\CaseWorldRepository;
use App\Simulation\Domain\Event\CaseStarted;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final readonly class AccusationVerdictHandler
{
    public function __construct(private CaseWorldRepository $worlds)
    {
    }

    public function __invoke(AccusationVerdictQuery $query): bool
    {
        $started = $this->worlds->history(CaseId::fromString($query->caseId))[0];

        return $started instanceof CaseStarted && $started->culpritId === $query->personId;
    }
}
