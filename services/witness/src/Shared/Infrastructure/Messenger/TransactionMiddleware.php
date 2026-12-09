<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Messenger;

use Doctrine\DBAL\Connection;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;

/** Кожна команда виконується в одній транзакції. Вбудований doctrine_transaction потребує ORM. */
final readonly class TransactionMiddleware implements MiddlewareInterface
{
    public function __construct(private Connection $connection)
    {
    }

    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        return $this->connection->transactional(
            static fn (): Envelope => $stack->next()->handle($envelope, $stack),
        );
    }
}
