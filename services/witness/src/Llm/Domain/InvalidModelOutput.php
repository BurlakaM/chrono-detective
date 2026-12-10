<?php

declare(strict_types=1);

namespace App\Llm\Domain;

/** The model answered, but the answer does not match the schema or format. */
final class InvalidModelOutput extends \RuntimeException
{
    private function __construct(string $message, public readonly bool $retryable = false)
    {
        parent::__construct($message);
    }

    public static function because(string $reason): self
    {
        return new self('The language model returned an invalid answer: '.$reason);
    }

    /** The provider failed to generate an answer matching the schema: another attempt may succeed. */
    public static function generationFailed(string $reason): self
    {
        return new self('The language model failed to generate an answer: '.$reason, true);
    }
}
