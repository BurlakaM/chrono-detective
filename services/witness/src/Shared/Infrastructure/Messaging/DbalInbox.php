<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Messaging;

use App\Shared\Application\Messaging\Inbox;
use App\Shared\Application\Messaging\IntegrationMessage;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(Inbox::class)]
final readonly class DbalInbox implements Inbox
{
    public function __construct(private Connection $connection)
    {
    }

    public function remember(IntegrationMessage $message): bool
    {
        $inserted = $this->connection->executeStatement(
            'INSERT INTO inbox (message_id, type, case_id, payload) VALUES (:id, :type, :case, :payload)
             ON CONFLICT (message_id) DO NOTHING',
            [
                'id' => $message->messageId,
                'type' => $message->type,
                'case' => $message->caseId,
                'payload' => json_encode($message->payload, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE),
            ],
        );

        return (int) $inserted === 1;
    }
}
