<?php

declare(strict_types=1);

namespace App\Investigation\Application\Query;

use App\Investigation\Domain\Branch;

final readonly class BranchesView
{
    /** @param list<Branch> $branches */
    public function __construct(
        public array $branches,
        public int $branchesLeft,
    ) {
    }
}
