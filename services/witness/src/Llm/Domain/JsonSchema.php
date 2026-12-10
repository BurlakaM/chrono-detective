<?php

declare(strict_types=1);

namespace App\Llm\Domain;

/**
 * Response schema. Groq strict mode requires every field in `required`
 * and additionalProperties: false on every object.
 */
final readonly class JsonSchema
{
    /** @param array<string, mixed> $definition */
    public function __construct(
        public string $name,
        public array $definition,
    ) {
    }
}
