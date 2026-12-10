<?php

declare(strict_types=1);

namespace App\Shared\Application\Messaging;

/** Envelope of a message between services. The formats are shown by the examples in /contracts. */
final readonly class IntegrationMessage
{
    /** @param array<mixed> $payload */
    public function __construct(
        public string $messageId,
        public string $type,
        public string $cellId,
        public string $caseId,
        public array $payload,
        public ?string $traceId = null,
    ) {
    }
}
