<?php

declare(strict_types=1);

namespace App\Interrogation\Application\Interrogate;

use App\Interrogation\Domain\Statement;
use App\Interrogation\Domain\WitnessFile;

/** "Answer the question knowing only this". Application does not care how. */
interface WitnessVoice
{
    /** @param list<Statement> $history */
    public function answer(WitnessFile $witness, array $history, string $question): Statement;
}
