<?php

declare(strict_types=1);

namespace App\Shared\Application\Messaging;

/** Конверт міжсервісного повідомлення. Формати описані прикладами в /contracts. */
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
