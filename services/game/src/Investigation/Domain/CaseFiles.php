<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

/** Проєкція того, що прислав world. */
interface CaseFiles
{
    /** @param array<mixed> $record тіло повідомлення world.case_recorded.v1 */
    public function store(string $caseId, array $record): void;

    public function find(string $caseId): ?CaseFile;

    /** @return list<Observation> усе, що сталося в місці протягом години */
    public function observationsAt(string $caseId, string $locationId, string $hour): array;

    public function clear(): void;
}
