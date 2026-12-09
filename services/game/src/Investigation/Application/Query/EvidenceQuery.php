<?php

declare(strict_types=1);

namespace App\Investigation\Application\Query;

final readonly class EvidenceQuery
{
    public function __construct(
        public string $caseId,
        public string $playerId,
        public ?string $branchId = null,
    ) {
    }
}
