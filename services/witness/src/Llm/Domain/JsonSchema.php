<?php

declare(strict_types=1);

namespace App\Llm\Domain;

/**
 * Схема відповіді. Для strict-режиму Groq усі поля мають бути в required,
 * а в кожному об'єкта має стояти additionalProperties: false.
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
