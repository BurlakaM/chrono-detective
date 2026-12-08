<?php

declare(strict_types=1);

namespace App\Simulation\Infrastructure;

use App\Shared\Infrastructure\Http\ExceptionStatusMap;
use App\Simulation\Domain\Exception\CaseNotFound;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(ExceptionStatusMap::class)]
final readonly class SimulationExceptionStatusMap implements ExceptionStatusMap
{
    public function statusFor(\Throwable $error): ?int
    {
        return $error instanceof CaseNotFound ? 404 : null;
    }
}
