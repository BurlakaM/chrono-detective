<?php

declare(strict_types=1);

namespace App\Interrogation\Domain;

final class WitnessNotFound extends \RuntimeException
{
    public static function with(string $caseId, string $personId): self
    {
        return new self(\sprintf('No witness "%s" in case "%s".', $personId, $caseId));
    }
}
