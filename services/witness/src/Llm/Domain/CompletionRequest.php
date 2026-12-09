<?php

declare(strict_types=1);

namespace App\Llm\Domain;

final readonly class CompletionRequest
{
    /** @param list<ChatMessage> $messages */
    public function __construct(
        public ModelTier $tier,
        public string $systemPrompt,
        public array $messages,
        public ?JsonSchema $schema,
        public int $maxOutputTokens,
    ) {
    }
}
