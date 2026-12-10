<?php

declare(strict_types=1);

namespace App\Investigation\Infrastructure;

use Lcobucci\JWT\Encoding\ChainedFormatter;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Signer\Hmac\Sha256;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Token\Builder;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Uid\Uuid;

/** Access tokens for the Mercure 1.x hub (RFC 9068): typ=at+jwt, iss, aud, exp and authorization_details. */
final readonly class MercureTokens
{
    private const int SUBSCRIBER_TTL = 3600;
    private const int PUBLISHER_TTL = 60;

    /**
     * @param non-empty-string $secret
     * @param non-empty-string $issuer
     * @param non-empty-string $audience
     */
    public function __construct(
        #[Autowire(env: 'MERCURE_JWT_SECRET')]
        private string $secret,
        #[Autowire(env: 'MERCURE_ISSUER')]
        private string $issuer,
        #[Autowire(env: 'MERCURE_RESOURCE_IDENTIFIER')]
        private string $audience,
    ) {
    }

    /** @param list<string> $topics */
    public function subscriber(array $topics): string
    {
        return $this->issue('subscribe', $topics, self::SUBSCRIBER_TTL);
    }

    public function publisher(): string
    {
        return $this->issue('publish', ['*'], self::PUBLISHER_TTL);
    }

    /** @param list<string> $topics */
    private function issue(string $action, array $topics, int $ttl): string
    {
        $now = new \DateTimeImmutable();

        return (new Builder(new JoseEncoder(), ChainedFormatter::withUnixTimestampDates()))
            ->withHeader('typ', 'at+jwt')
            ->issuedBy($this->issuer)
            ->relatedTo($this->issuer)
            ->permittedFor($this->audience)
            ->identifiedBy('urn:uuid:'.Uuid::v7()->toRfc4122())
            ->issuedAt($now)
            ->expiresAt($now->modify('+'.$ttl.' seconds'))
            ->withClaim('client_id', $this->issuer)
            ->withClaim('authorization_details', [[
                'type' => 'https://mercure.rocks/authorization-detail',
                'actions' => [$action],
                'topics' => array_map(static fn (string $topic): array => ['match' => $topic], $topics),
            ]])
            ->getToken(new Sha256(), InMemory::plainText($this->secret))
            ->toString();
    }
}
