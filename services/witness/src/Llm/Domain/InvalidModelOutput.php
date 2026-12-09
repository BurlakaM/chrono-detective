<?php

declare(strict_types=1);

namespace App\Llm\Domain;

/** Модель відповіла, але відповідь не відповідає схемі чи формату. */
final class InvalidModelOutput extends \RuntimeException
{
    public static function because(string $reason): self
    {
        return new self('The language model returned an invalid answer: '.$reason);
    }
}
