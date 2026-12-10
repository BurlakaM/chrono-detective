<?php

declare(strict_types=1);

namespace App\Interrogation\Domain;

/** A witness's answer to a question. The log is append-only, replay never calls the model. */
final readonly class Statement
{
    /** @param list<string> $revealedFactIds */
    public function __construct(
        public string $question,
        public string $reply,
        public Mood $mood,
        public array $revealedFactIds,
        public bool $degraded,
        public string $model,
        public int $inputTokens,
        public int $outputTokens,
    ) {
    }
}
