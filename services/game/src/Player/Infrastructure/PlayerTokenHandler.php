<?php

declare(strict_types=1);

namespace App\Player\Infrastructure;

use App\Player\Domain\ApiToken;
use App\Player\Domain\PlayerRepository;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

final readonly class PlayerTokenHandler implements AccessTokenHandlerInterface
{
    public function __construct(private PlayerRepository $players)
    {
    }

    public function getUserBadgeFrom(#[\SensitiveParameter] string $accessToken): UserBadge
    {
        $playerId = $this->players->findIdByTokenHash(ApiToken::hash($accessToken))
            ?? throw new BadCredentialsException('Unknown token.');

        return new UserBadge($playerId, static fn (): InMemoryUser => new InMemoryUser($playerId, null, ['ROLE_PLAYER']));
    }
}
