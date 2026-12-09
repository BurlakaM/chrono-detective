<?php

declare(strict_types=1);

namespace App\Investigation\Infrastructure;

use Symfony\Component\Mercure\Jwt\TokenProviderInterface;

/** Токен видавця для хаба: штатні провайдери Symfony не вміють заголовок typ=at+jwt. */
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
