<?php

declare(strict_types=1);

namespace App\Investigation\Application\Command;

final readonly class InspectLocationCommand
{
    public function __construct(
        public string $caseId,
        public string $playerId,
        public string $locationId,
        public string $hour,
        public ?string $branchId = null,
    ) {
    }
}
