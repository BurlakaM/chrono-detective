<?php

declare(strict_types=1);

namespace App\Llm\Domain;

final readonly class CompletionResult
{
    public function __construct(
        public string $content,
        public string $model,
        public int $inputTokens,
        public int $outputTokens,
    ) {
    }
}
