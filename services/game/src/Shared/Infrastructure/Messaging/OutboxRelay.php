<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Messaging;

use App\Shared\Application\Messaging\IntegrationMessage;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;

final readonly class OutboxRelay
{
    public function __construct(
        private Connection $connection,
        #[Autowire(service: 'messenger.transport.outgoing')]
        private SenderInterface $sender,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * Доставка щонайменше раз: published_at ставиться лише після підтвердження брокера.
     *
     * @return int скільки повідомлень відправлено
     */
    public function relayBatch(int $limit = 50): int
    {
        return $this->connection->transactional(function () use ($limit): int {
            $rows = $this->connection->fetchAllAssociative(
                'SELECT id, message_id, type, cell_id, case_id, payload, trace_id FROM outbox
                 WHERE published_at IS NULL ORDER BY id LIMIT '.$limit.' FOR UPDATE SKIP LOCKED',
            );

            $published = 0;
            foreach ($rows as $row) {
                try {
                    $this->sender->send(new Envelope($this->toMessage($row)));
                } catch (\Throwable $e) {
                    $this->logger->error('Outbox publish failed.', ['exception' => $e, 'id' => $row['id']]);
                    $this->connection->executeStatement(
                        'UPDATE outbox SET attempts = attempts + 1, last_error = :error WHERE id = :id',
                        ['error' => $e->getMessage(), 'id' => $row['id']],
                    );

                    // Не перескакуємо через повідомлення, щоб зберегти порядок.
                    break;
                }

                $this->connection->executeStatement(
                    'UPDATE outbox SET published_at = now(), attempts = attempts + 1, last_error = NULL WHERE id = :id',
                    ['id' => $row['id']],
                );
                ++$published;
            }

            return $published;
        });
    }

    /** @param array<string, mixed> $row */
    private function toMessage(array $row): IntegrationMessage
    {
        ['message_id' => $id, 'type' => $type, 'cell_id' => $cell, 'case_id' => $case, 'payload' => $json, 'trace_id' => $traceId] = $row;
        if (!\is_string($id) || !\is_string($type) || !\is_string($cell) || !\is_string($case) || !\is_string($json)) {
            throw new \UnexpectedValueException('Corrupted outbox row.');
        }
        $payload = json_decode($json, true, flags: \JSON_THROW_ON_ERROR);

        return new IntegrationMessage($id, $type, $cell, $case, \is_array($payload) ? $payload : [], \is_string($traceId) ? $traceId : null);
    }
}
