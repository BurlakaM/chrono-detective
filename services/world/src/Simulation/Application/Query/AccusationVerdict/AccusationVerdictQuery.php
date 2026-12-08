<?php

declare(strict_types=1);

namespace App\Simulation\Application\Query\AccusationVerdict;

final readonly class AccusationVerdictQuery
{
    public function __construct(
        public string $caseId,
        public string $personId,
    ) {
    }
}
