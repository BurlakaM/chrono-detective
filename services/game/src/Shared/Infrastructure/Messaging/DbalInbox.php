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

    public function received(string $type): iterable
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT case_id, payload FROM inbox WHERE type = :type ORDER BY processed_at, message_id',
            ['type' => $type],
        );

        foreach ($rows as ['case_id' => $caseId, 'payload' => $json]) {
            if (!\is_string($caseId) || !\is_string($json)) {
                throw new \UnexpectedValueException('Corrupted inbox row.');
            }
            $payload = json_decode($json, true, flags: \JSON_THROW_ON_ERROR);
            yield $caseId => \is_array($payload) ? $payload : [];
        }
    }
}
