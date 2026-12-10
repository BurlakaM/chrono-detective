<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

interface Branches
{
    /** A new branch waits until world has played it to the end of the day. */
    public function add(Branch $branch): void;

    public function markReady(string $branchId): void;

    public function find(string $caseId, string $branchId): ?Branch;

    /** @return list<Branch> oldest first */
    public function of(string $caseId): array;
}
