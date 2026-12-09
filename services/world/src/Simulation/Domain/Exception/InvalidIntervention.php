<?php

declare(strict_types=1);

namespace App\Simulation\Domain\Exception;

final class InvalidIntervention extends \DomainException
{
    public static function because(string $reason): self
    {
        return new self('Invalid intervention: '.$reason);
    }
}
