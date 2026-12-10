<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Tracing;

use Psr\Log\AbstractLogger;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;

/** Adds the trace id to every log line: `docker compose logs | grep <id>` shows the path across services. */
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
