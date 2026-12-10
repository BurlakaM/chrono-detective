<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Tracing;

/**
 * Trace identifier of the current request or message (W3C Trace Context format: 32 hex).
 * It travels through HTTP, the outbox and RabbitMQ, so one player action shows up in the logs of all services.
 */
final class TraceContext
{
    private const string ID = '/^[0-9a-f]{32}$/';
    private const string TRACEPARENT = '/^00-([0-9a-f]{32})-[0-9a-f]{16}-[0-9a-f]{2}$/';

    private ?string $traceId = null;

    /** Start of an incoming HTTP request: continue the caller's trace or start a new one. */
    public function beginFromHeader(?string $traceparent): void
    {
        $matches = [];
        $found = $traceparent !== null && preg_match(self::TRACEPARENT, $traceparent, $matches) === 1 ? $matches[1] : null;
        $this->join($found);
    }

    /** Start of handling a message that brought its own trace id. */
    public function join(?string $traceId): void
    {
        $valid = $traceId !== null && preg_match(self::ID, $traceId) === 1 && $traceId !== str_repeat('0', 32);
        $this->traceId = $valid ? $traceId : bin2hex(random_bytes(16));
    }

    public function restore(?string $traceId): void
    {
        $this->traceId = $traceId;
    }

    public function current(): ?string
    {
        return $this->traceId;
    }

    /** Outside a request (console command) the trace is created on first use. */
    public function traceId(): string
    {
        return $this->traceId ??= bin2hex(random_bytes(16));
    }

    /** Header for internal HTTP calls: the next service continues the same trace. */
    public function traceparent(): string
    {
        return \sprintf('00-%s-%s-01', $this->traceId(), bin2hex(random_bytes(8)));
    }
}
