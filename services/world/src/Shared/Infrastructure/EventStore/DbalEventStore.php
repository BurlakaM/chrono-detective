<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\EventStore;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

final readonly class DbalEventStore
{
    public function __construct(private Connection $connection)
    {
    }

    /**
     * @param list<StoredEvent>     $events
     * @param array<string, string> $metadata
     *
     * @throws StreamVersionConflict if someone appended to the stream after $expectedVersion
     */
    public function append(string $streamId, int $expectedVersion, array $events, array $metadata): void
    {
        try {
            $this->connection->transactional(function () use ($streamId, $expectedVersion, $events, $metadata): void {
                $version = $expectedVersion;
                foreach ($events as $event) {
                    $this->connection->insert('events', [
                        'stream_id' => $streamId,
                        'version' => ++$version,
                        'event_type' => $event->type,
                        'payload' => json_encode($event->payload, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE),
                        'metadata' => json_encode($metadata, \JSON_THROW_ON_ERROR),
                    ]);
                }
            });
        } catch (UniqueConstraintViolationException $e) {
            throw StreamVersionConflict::onStream($streamId, $e);
        }
    }

    /** @return list<StoredEvent> */
    public function load(string $streamId): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT event_type, payload FROM events WHERE stream_id = :stream ORDER BY version',
            ['stream' => $streamId],
        );

        $events = [];
        foreach ($rows as $row) {
            $type = $row['event_type'];
            $json = $row['payload'];
            if (!\is_string($type) || !\is_string($json)) {
                throw new \UnexpectedValueException('Corrupted event row.');
            }
            $payload = json_decode($json, true, flags: \JSON_THROW_ON_ERROR);
            if (!\is_array($payload)) {
                throw new \UnexpectedValueException('Event payload must be a JSON object.');
            }
            $events[] = new StoredEvent($type, $payload);
        }

        return $events;
    }
}
