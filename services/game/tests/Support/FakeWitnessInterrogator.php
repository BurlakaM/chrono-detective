<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Investigation\Domain\WitnessAnswer;
use App\Investigation\Domain\WitnessInterrogator;

final readonly class FakeWitnessInterrogator implements WitnessInterrogator
{
    public function ask(string $caseId, string $personId, string $question): WitnessAnswer
    {
        return new WitnessAnswer($personId, 'I was in the library.', 'calm', false, [
            ['id' => $personId.'-1', 'time' => '19:00', 'locationId' => 'library', 'text' => 'You were at Library.', 'summary' => 'was here'],
        ]);
    }
}
