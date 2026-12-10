<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

/** The player named a place, time or person that is not in the case (HTTP 422). */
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

    public static function moment(string $time): self
    {
        return new self(\sprintf('You cannot intervene at "%s": pick a quarter of an hour after the start and no later than the crime.', $time));
    }

    public static function branch(string $id): self
    {
        return new self(\sprintf('There is no ready branch "%s" in this case.', $id));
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
