<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

/** Only world knows the solution, the game does not store it. */
interface TruthOracle
{
    public function isCulprit(string $caseId, string $personId): bool;
}
