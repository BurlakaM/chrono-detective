<?php

declare(strict_types=1);

namespace App\Interrogation\Application\Interrogate;

use App\Interrogation\Domain\Mood;

/** What the person who asked gets to see. */
final readonly class Testimony
{
    /** @param list<array{id: string, time: string, locationId: string, text: string, summary: string}> $revealedFacts */
    public function __construct(
        public string $personId,
        public string $reply,
        public Mood $mood,
        public array $revealedFacts,
        public bool $degraded,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'personId' => $this->personId,
            'reply' => $this->reply,
            'mood' => $this->mood->value,
            'degraded' => $this->degraded,
            'revealedFacts' => $this->revealedFacts,
        ];
    }
}
