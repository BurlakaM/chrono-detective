<?php

declare(strict_types=1);

namespace App\Interrogation\Domain;

/** Відповідь свідка на питання. Журнал лише дописується, replay модель не викликає. */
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
