<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Messaging;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;

#[AsCommand(name: 'chrono:outbox:relay', description: 'Publish outbox messages to the broker.')]
final readonly class RelayOutboxCommand
{
    public function __construct(private OutboxRelay $relay)
    {
    }

    public function __invoke(
        #[Option]
        bool $once = false,
    ): int {
        do {
            if ($this->relay->relayBatch() === 0 && !$once) {
                usleep(500_000);
            }
        } while (!$once);

        return Command::SUCCESS;
    }
}
