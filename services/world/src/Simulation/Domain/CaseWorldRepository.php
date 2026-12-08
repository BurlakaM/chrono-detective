<?php

declare(strict_types=1);

namespace App\Simulation\Domain;

use App\Shared\Domain\DomainEvent;
use App\Simulation\Domain\Exception\CaseNotFound;
use App\Simulation\Domain\Exception\ConcurrentCaseUpdate;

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
}
