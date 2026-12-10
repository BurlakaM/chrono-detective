<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

/**
 * An alternative branch of a case: what if the player had led $personId to $locationId at $time.
 * Branch evidence is projected under the branch's own id, so it is inspected the same way as the case.
 */
final readonly class Branch
{
    public function __construct(
        public string $id,
        public string $caseId,
        public string $personId,
        public string $locationId,
        public string $time,
        public bool $ready,
    ) {
    }
}
