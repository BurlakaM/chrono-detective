<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

/** Гравець назвав місце, час чи людину, яких у справі немає (HTTP 422). */
final class UnknownSubject extends \DomainException
{
    public static function location(string $id): self
    {
        return new self(\sprintf('There is no location "%s" in this case.', $id));
    }

    public static function hour(string $hour): self
    {
        return new self(\sprintf('The case day has no hour "%s".', $hour));
    }

    public static function witness(string $id): self
    {
        return new self(\sprintf('"%s" is not a witness in this case.', $id));
    }

    public static function suspect(string $id): self
    {
        return new self(\sprintf('"%s" cannot be accused.', $id));
    }
}
