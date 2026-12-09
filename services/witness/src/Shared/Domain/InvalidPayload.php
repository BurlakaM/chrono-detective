<?php

declare(strict_types=1);

namespace App\Shared\Domain;

final class InvalidPayload extends \InvalidArgumentException
{
    public static function expected(string $key, string $type): self
    {
        return new self(\sprintf('Field "%s" must be a %s.', $key, $type));
    }
}
