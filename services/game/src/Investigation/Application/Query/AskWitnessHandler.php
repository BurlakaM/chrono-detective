<?php

declare(strict_types=1);

namespace App\Investigation\Application\Query;

use App\Investigation\Domain\CaseFiles;
use App\Investigation\Domain\InvestigationRepository;
use App\Investigation\Domain\RuleViolation;
use App\Investigation\Domain\WitnessInterrogator;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final readonly class AskWitnessHandler
{
    public function __construct(
        private InvestigationRepository $investigations,
        private CaseFiles $caseFiles,
        private WitnessInterrogator $interrogator,
    ) {
    }

    /** @return array<string, mixed> */
    public function __invoke(AskWitnessQuery $query): array
    {
        // Без блокування рядка: відповідь моделі може тривати секунди.
        $this->investigations->get($query->caseId, $query->playerId)->assertOpen();
        ($this->caseFiles->find($query->caseId) ?? throw RuleViolation::notReady())->assertCanQuestion($query->personId);

        return $this->interrogator->ask($query->caseId, $query->personId, $query->question)->toArray();
    }
}
