<?php

declare(strict_types=1);

namespace App\Investigation\Application\Query;

final readonly class AskWitnessQuery
{
    public function __construct(
        public string $caseId,
        public string $playerId,
        public string $personId,
        public string $question,
    ) {
    }
}
