<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

final class InvestigationNotFound extends \DomainException
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('Case "%s" does not exist.', $id));
    }
}
