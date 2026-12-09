<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Tracing;

use Psr\Log\AbstractLogger;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;

/** Додає trace id до кожного рядка логу: `docker compose logs | grep <id>` показує шлях через сервіси. */
#[AsDecorator(decorates: 'logger')]
final class TracedLogger extends AbstractLogger
{
    public function __construct(
        #[AutowireDecorated]
        private readonly LoggerInterface $inner,
        private readonly TraceContext $trace,
    ) {
    }

    public function log(mixed $level, string|\Stringable $message, array $context = []): void
    {
        $traceId = $this->trace->current();
        $this->inner->log($level, $traceId === null ? $message : \sprintf('[trace %s] %s', $traceId, $message), $context);
    }
}
