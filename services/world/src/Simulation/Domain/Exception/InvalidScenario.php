<?php

declare(strict_types=1);

namespace App\Simulation\Domain\Exception;

final class InvalidScenario extends \DomainException
{
    public static function because(string $reason): self
    {
        return new self('Invalid scenario: '.$reason);
    }

    public static function unknown(string $scenarioId): self
    {
        return new self(\sprintf('Unknown scenario "%s".', $scenarioId));
    }
}
