<?php

declare(strict_types=1);

namespace App\Shared\Application\Messaging;

interface Outbox
{
    /**
     * Stores the message in the same transaction as the state changes.
     *
     * @param array<mixed> $payload
     */
    public function add(string $type, string $caseId, array $payload): void;
}
