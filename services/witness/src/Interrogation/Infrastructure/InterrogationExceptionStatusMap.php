<?php

declare(strict_types=1);

namespace App\Interrogation\Infrastructure;

use App\Interrogation\Domain\WitnessNotFound;
use App\Shared\Infrastructure\Http\ExceptionStatusMap;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(ExceptionStatusMap::class)]
final readonly class InterrogationExceptionStatusMap implements ExceptionStatusMap
{
    public function statusFor(\Throwable $error): ?int
    {
        return $error instanceof WitnessNotFound ? 404 : null;
    }
}
