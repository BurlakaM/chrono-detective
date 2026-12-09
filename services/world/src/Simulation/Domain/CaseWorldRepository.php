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
     * Відгалужує нову гілку від основної історії перед тіком $at і повертає світ на момент розгалуження.
     * Батьківські події не копіюються: гілка читає їх з основного потоку.
     *
     * @throws CaseNotFound
     * @throws InvalidIntervention
     */
    public function fork(CaseId $id, string $branchId, GameTime $at): CaseWorld;

    /** Дописує власні події гілки. */
    public function saveBranch(CaseId $id, string $branchId, CaseWorld $world): void;

    /**
     * Батьківські події до точки розгалуження, а за ними власні події гілки.
     *
     * @return non-empty-list<DomainEvent>
     *
     * @throws CaseNotFound
     */
    public function branchHistory(CaseId $id, string $branchId): array;
}
