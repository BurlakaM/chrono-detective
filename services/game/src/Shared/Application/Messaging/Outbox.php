<?php

declare(strict_types=1);

namespace App\Shared\Application\Messaging;

interface Outbox
{
    /**
     * Записує повідомлення в тій самій транзакції, що й зміни стану.
     *
     * @param array<mixed> $payload
     */
    public function add(string $type, string $caseId, array $payload): void;
}
