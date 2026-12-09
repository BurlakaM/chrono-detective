<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Messaging;

use App\Shared\Application\Messaging\Outbox;
use App\Shared\Infrastructure\Tracing\TraceContext;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Uid\Uuid;

#[AsAlias(Outbox::class)]
final readonly class DbalOutbox implements Outbox
{
    public function __construct(
        private Connection $connection,
        private TraceContext $trace,
        #[Autowire(env: 'CELL_ID')]
        private string $cellId,
    ) {
    }

    public function add(string $type, string $caseId, array $payload): void
    {
        $this->connection->insert('outbox', [
            'message_id' => Uuid::v7()->toRfc4122(),
            'type' => $type,
            'cell_id' => $this->cellId,
            'case_id' => $caseId,
            'trace_id' => $this->trace->traceId(),
            'payload' => json_encode($payload, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE),
        ]);
    }
}
