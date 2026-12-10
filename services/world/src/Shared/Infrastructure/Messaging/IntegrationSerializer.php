<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Messaging;

use App\Shared\Application\Messaging\IntegrationMessage;
use App\Shared\Domain\InvalidPayload;
use App\Shared\Domain\Payload;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\MessageDecodingFailedException;
use Symfony\Component\Messenger\Stamp\RedeliveryStamp;
use Symfony\Component\Messenger\Transport\Serialization\SerializerInterface;

/** JSON without PHP class names, so services do not depend on each other's code. */
final readonly class IntegrationSerializer implements SerializerInterface
{
    private const string RETRY_HEADER = 'x-retry-count';

    public function decode(array $encodedEnvelope): Envelope
    {
        try {
            $data = json_decode($encodedEnvelope['body'], true, flags: \JSON_THROW_ON_ERROR);
            if (!\is_array($data)) {
                throw new MessageDecodingFailedException('Message body must be a JSON object.');
            }
            $body = new Payload($data);
            $message = new IntegrationMessage(
                $body->string('messageId'),
                $body->string('type'),
                $body->string('cellId'),
                $body->string('caseId'),
                $body->raw('payload'),
                $body->optionalString('traceId'),
            );
        } catch (\JsonException|InvalidPayload $e) {
            throw new MessageDecodingFailedException($e->getMessage(), previous: $e);
        }

        $retries = (int) ($encodedEnvelope['headers'][self::RETRY_HEADER] ?? 0);

        // The attempt counter must survive the broker, otherwise retries never end.
        return new Envelope($message, $retries > 0 ? [new RedeliveryStamp($retries)] : []);
    }

    public function encode(Envelope $envelope): array
    {
        $message = $envelope->getMessage();
        if (!$message instanceof IntegrationMessage) {
            throw new \LogicException(\sprintf('Cannot send "%s" between services.', $message::class));
        }

        return [
            'body' => json_encode([
                'messageId' => $message->messageId,
                'type' => $message->type,
                'cellId' => $message->cellId,
                'caseId' => $message->caseId,
                'payload' => $message->payload,
                'traceId' => $message->traceId,
            ], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE),
            'headers' => [
                'Content-Type' => 'application/json',
                self::RETRY_HEADER => (string) RedeliveryStamp::getRetryCountFromEnvelope($envelope),
            ],
        ];
    }
}
