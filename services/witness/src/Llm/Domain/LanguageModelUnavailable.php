<?php

declare(strict_types=1);

namespace App\Llm\Domain;

/** Модель не відповіла: мережа, ліміти, помилка сервера. Можна спробувати пізніше. */
final class LanguageModelUnavailable extends \RuntimeException
{
    private function __construct(string $message, public readonly ?int $retryAfterSeconds)
    {
        parent::__construct($message);
    }

    public static function because(string $reason): self
    {
        return new self('The language model is unavailable: '.$reason, null);
    }

    public static function rateLimited(?int $retryAfterSeconds): self
    {
        return new self('The language model rate limit was hit.', $retryAfterSeconds);
    }
}
