<?php

declare(strict_types=1);

namespace App\Llm\Domain;

final readonly class UsageRow
{
    public function __construct(
        public string $tier,
        public string $model,
        public string $outcome,
        public int $calls,
        public int $inputTokens,
        public int $outputTokens,
        public int $milliseconds,
    ) {
    }
}
