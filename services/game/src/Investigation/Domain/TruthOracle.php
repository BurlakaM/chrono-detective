<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

/** Розгадку знає лише world, гра її не зберігає. */
interface TruthOracle
{
    public function isCulprit(string $caseId, string $personId): bool;
}
