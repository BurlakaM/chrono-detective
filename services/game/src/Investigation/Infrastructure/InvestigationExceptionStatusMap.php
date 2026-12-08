<?php

declare(strict_types=1);

namespace App\Investigation\Infrastructure;

use App\Investigation\Domain\InvestigationNotFound;
use App\Investigation\Domain\RuleViolation;
use App\Investigation\Domain\UnknownSubject;
use App\Shared\Infrastructure\Http\ExceptionStatusMap;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpClientException;

#[AsAlias(ExceptionStatusMap::class)]
final readonly class InvestigationExceptionStatusMap implements ExceptionStatusMap
{
    public function statusFor(\Throwable $error): ?int
    {
        return match (true) {
            $error instanceof InvestigationNotFound => 404,
            $error instanceof RuleViolation => 409,
            $error instanceof UnknownSubject => 422,
            $error instanceof HttpClientException => 503,
            default => null,
        };
    }
}
