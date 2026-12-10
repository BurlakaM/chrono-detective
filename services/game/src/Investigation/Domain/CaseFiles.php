<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

/** Projection of what world sent. */
interface CaseFiles
{
    /** @param array<mixed> $record body of the world.case_recorded.v1 message */
    public function store(string $caseId, array $record): void;

    /**
     * Observations of one branch; the branch id is the projection key.
     *
     * @param list<\App\Shared\Domain\Payload> $observations
     */
    public function storeObservations(string $subjectId, array $observations): void;

    public function find(string $caseId): ?CaseFile;

    /** @return list<Observation> everything that happened at a place during an hour */
    public function observationsAt(string $caseId, string $locationId, string $hour): array;

    public function clear(): void;
}
