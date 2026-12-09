<?php

declare(strict_types=1);

namespace App\Investigation\Infrastructure;

use App\Investigation\Domain\TruthOracle;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[AsAlias(TruthOracle::class)]
final readonly class HttpTruthOracle implements TruthOracle
{
    public function __construct(
        private HttpClientInterface $httpClient,
        #[Autowire(env: 'WORLD_URL')]
        private string $worldUrl,
    ) {
    }

    public function isCulprit(string $caseId, string $personId): bool
    {
        // Короткий таймаут: на час запиту тримаємо блокування рядка.
        $response = $this->httpClient->request('POST', $this->worldUrl.'/internal/cases/'.$caseId.'/accusation', [
            'json' => ['personId' => $personId],
            'timeout' => 10,
            'max_duration' => 5,
        ])->toArray();

        $correct = $response['correct'] ?? null;

        return \is_bool($correct) ? $correct : throw new \UnexpectedValueException('World sent no verdict.');
    }
}
