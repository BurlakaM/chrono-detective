<?php

declare(strict_types=1);

namespace App\Investigation\Infrastructure;

use Symfony\Component\Mercure\Jwt\TokenProviderInterface;

/** Publisher token for the hub: the stock Symfony providers cannot set the typ=at+jwt header. */
final readonly class MercurePublisherToken implements TokenProviderInterface
{
    public function __construct(private MercureTokens $tokens)
    {
    }

    public function getJwt(): string
    {
        return $this->tokens->publisher();
    }
}
