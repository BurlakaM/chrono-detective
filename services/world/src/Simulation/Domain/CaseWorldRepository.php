<?php

declare(strict_types=1);

namespace App\Simulation\Domain;

use App\Shared\Domain\DomainEvent;
use App\Simulation\Domain\Exception\CaseNotFound;
use App\Simulation\Domain\Exception\ConcurrentCaseUpdate;
use App\Simulation\Domain\Exception\InvalidIntervention;

interface CaseWorldRepository
{
    /** @throws CaseNotFound */
    public function get(CaseId $id): CaseWorld;

    /** @throws ConcurrentCaseUpdate */
    public function save(CaseWorld $world): void;

    /**
     * @return non-empty-list<DomainEvent>
     *
     * @throws CaseNotFound
     */
    public function history(CaseId $id): array;

    /**
     * Forks a new branch from the main timeline before tick $at and returns the world at the fork.
     * Parent events are not copied: the branch reads them from the main stream.
     *
     * @throws CaseNotFound
     * @throws InvalidIntervention
     */
    public function fork(CaseId $id, string $branchId, GameTime $at): CaseWorld;

    /** Appends the branch's own events. */
    public function saveBranch(CaseId $id, string $branchId, CaseWorld $world): void;

    /**
     * Parent events up to the fork, followed by the branch's own events.
     *
     * @return non-empty-list<DomainEvent>
     *
     * @throws CaseNotFound
     */
    public function branchHistory(CaseId $id, string $branchId): array;
}
