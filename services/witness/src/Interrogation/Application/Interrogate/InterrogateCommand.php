<?php

declare(strict_types=1);

namespace App\Interrogation\Application\Interrogate;

final readonly class InterrogateCommand
{
    public function __construct(
        public string $caseId,
        public string $personId,
        public string $question,
    ) {
    }
}
