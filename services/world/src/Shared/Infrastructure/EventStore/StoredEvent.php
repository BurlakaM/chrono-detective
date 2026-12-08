<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\EventStore;

final readonly class StoredEvent
{
    /** @param array<mixed> $payload */
    public function __construct(
        public string $type,
        public array $payload,
    ) {
    }
}
