<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Investigation\Domain\TruthOracle;

/** In the example from /contracts the culprit is Ivanna. */
final readonly class FakeTruthOracle implements TruthOracle
{
    public function isCulprit(string $caseId, string $personId): bool
    {
        return $personId === 'ivanna';
    }
}
