<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

interface Inspections
{
    public function has(string $caseId, string $locationId, string $hour): bool;

    public function add(string $caseId, string $locationId, string $hour): void;

    /** @return list<array{locationId: string, hour: string}> */
    public function of(string $caseId): array;
}
