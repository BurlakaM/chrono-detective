<?php

declare(strict_types=1);

namespace App\Interrogation\Application\Interrogate;

use App\Interrogation\Domain\Statement;
use App\Interrogation\Domain\WitnessFile;

/** "Відповісти на питання, знаючи лише це". Як саме, Application не цікавить. */
interface WitnessVoice
{
    /** @param list<Statement> $history */
    public function answer(WitnessFile $witness, array $history, string $question): Statement;
}
