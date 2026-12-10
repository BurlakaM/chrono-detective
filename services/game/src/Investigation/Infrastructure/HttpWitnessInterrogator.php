<?php

declare(strict_types=1);

namespace App\Investigation\Infrastructure;

use App\Investigation\Domain\UnknownSubject;
use App\Investigation\Domain\WitnessAnswer;
use App\Investigation\Domain\WitnessInterrogator;
use App\Shared\Domain\InvalidPayload;
use App\Shared\Domain\Payload;
use App\Shared\Infrastructure\Tracing\TraceContext;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[AsAlias(WitnessInterrogator::class)]
final readonly class HttpWitnessInterrogator implements WitnessInterrogator
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private TraceContext $trace,
        #[Autowire(env: 'WITNESS_URL')]
        private string $witnessUrl,
    ) {
    }

    public function ask(string $caseId, string $personId, string $question): WitnessAnswer
    {
        try {
            // The model may be slow and retries are possible: the timeout is longer than the one for world.
            $data = $this->httpClient->request('POST', \sprintf('%s/internal/cases/%s/witnesses/%s/questions', $this->witnessUrl, $caseId, $personId), [
                'headers' => ['traceparent' => $this->trace->traceparent()],
                'json' => ['question' => $question],
                'timeout' => 40,
                'max_duration' => 45,
            ])->toArray();
        } catch (ClientExceptionInterface $e) {
            throw $e->getResponse()->getStatusCode() === 404 ? UnknownSubject::witness($personId) : $e;
        }

        try {
            $answer = new Payload($data);
            $facts = [];
            foreach ($answer->objects('revealedFacts') as $fact) {
                $facts[] = ['id' => $fact->string('id'), 'time' => $fact->string('time'), 'locationId' => $fact->string('locationId'), 'text' => $fact->string('text'), 'summary' => $fact->string('summary')];
            }
            $degraded = $data['degraded'] ?? null;

            return new WitnessAnswer($answer->string('personId'), $answer->string('reply'), $answer->string('mood'), \is_bool($degraded) && $degraded, $facts);
        } catch (InvalidPayload $e) {
            throw new \UnexpectedValueException('Witness sent a malformed answer.', 0, $e);
        }
    }
}
