<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Investigation\Domain\TruthOracle;

/** У прикладі з /contracts винна Іванна. */
final readonly class FakeTruthOracle implements TruthOracle
{
    public function isCulprit(string $caseId, string $personId): bool
    {
        return $personId === 'ivanna';
    }
}
