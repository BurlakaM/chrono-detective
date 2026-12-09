<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Tracing;

use App\Shared\Application\Messaging\IntegrationMessage;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;

/** Обробка повідомлення йде в трейсі того, хто його відправив. */
final readonly class TraceMessageMiddleware implements MiddlewareInterface
{
    public function __construct(private TraceContext $trace)
    {
    }

    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        $message = $envelope->getMessage();
        if (!$message instanceof IntegrationMessage) {
            return $stack->next()->handle($envelope, $stack);
        }

        $previous = $this->trace->current();
        $this->trace->join($message->traceId);
        try {
            return $stack->next()->handle($envelope, $stack);
        } finally {
            $this->trace->restore($previous);
        }
    }
}
