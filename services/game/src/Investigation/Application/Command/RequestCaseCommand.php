<?php

declare(strict_types=1);

namespace App\Investigation\Application\Command;

final readonly class RequestCaseCommand
{
    public function __construct(
        public string $caseId,
        public string $playerId,
        public string $scenarioId,
        public int $seed,
    ) {
    }
}
