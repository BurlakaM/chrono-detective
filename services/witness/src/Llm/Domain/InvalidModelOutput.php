<?php

declare(strict_types=1);

namespace App\Llm\Domain;

/** Модель відповіла, але відповідь не відповідає схемі чи формату. */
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

    /** Провайдер не зміг згенерувати відповідь за схемою: наступна спроба може вдатися. */
    public static function generationFailed(string $reason): self
    {
        return new self('The language model failed to generate an answer: '.$reason, true);
    }
}
