<?php

declare(strict_types=1);

namespace App\Simulation\Application\Command\StartCase;

final readonly class StartCaseCommand
{
    public function __construct(
        public string $caseId,
        public string $scenarioId,
        public int $seed,
    ) {
    }
}
