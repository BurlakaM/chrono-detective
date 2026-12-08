<?php

declare(strict_types=1);

namespace App\Shared\Application\Messaging;

interface Inbox
{
    /** @return bool false, якщо це повідомлення вже оброблене */
    public function remember(IntegrationMessage $message): bool;

    /** @return iterable<string, array<mixed>> caseId => тіло, у порядку отримання */
    public function received(string $type): iterable;
}
