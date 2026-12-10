<?php

declare(strict_types=1);

namespace App\Shared\Application\Messaging;

interface Inbox
{
    /** @return bool false if this message has already been processed */
    public function remember(IntegrationMessage $message): bool;
}
