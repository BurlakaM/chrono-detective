<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

interface Branches
{
    /** Нова гілка чекає, поки world прожене її до кінця доби. */
    public function add(Branch $branch): void;

    public function markReady(string $branchId): void;

    public function find(string $caseId, string $branchId): ?Branch;

    /** @return list<Branch> від найстарішої */
    public function of(string $caseId): array;
}
