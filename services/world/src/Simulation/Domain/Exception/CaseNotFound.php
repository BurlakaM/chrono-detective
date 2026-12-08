<?php

declare(strict_types=1);

namespace App\Simulation\Domain\Exception;

use App\Simulation\Domain\CaseId;

final class CaseNotFound extends \DomainException
{
    public static function withId(CaseId $id): self
    {
        return new self(\sprintf('Case "%s" does not exist.', $id->toString()));
    }
}
