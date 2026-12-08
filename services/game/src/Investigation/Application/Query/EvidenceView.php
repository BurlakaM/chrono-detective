<?php

declare(strict_types=1);

namespace App\Investigation\Application\Query;

use App\Investigation\Domain\Observation;

final readonly class EvidenceView
{
    /**
     * @param list<array{locationId: string, hour: string}> $inspections
     * @param list<Observation>                             $observations
     */
    public function __construct(
        public array $inspections,
        public array $observations,
    ) {
    }
}
