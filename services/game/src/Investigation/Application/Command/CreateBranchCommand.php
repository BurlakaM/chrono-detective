<?php

declare(strict_types=1);

namespace App\Investigation\Application\Command;

final readonly class CreateBranchCommand
{
    public function __construct(
        public string $caseId,
        public string $playerId,
        public string $branchId,
        public string $personId,
        public string $locationId,
        public string $time,
    ) {
    }
}
