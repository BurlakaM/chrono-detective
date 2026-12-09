<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

final readonly class WitnessAnswer
{
    /** @param list<array<string, string>> $revealedFacts */
    public function __construct(
        public string $personId,
        public string $reply,
        public string $mood,
        public bool $degraded,
        public array $revealedFacts,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'personId' => $this->personId,
            'reply' => $this->reply,
            'mood' => $this->mood,
            'degraded' => $this->degraded,
            'revealedFacts' => $this->revealedFacts,
        ];
    }
}
