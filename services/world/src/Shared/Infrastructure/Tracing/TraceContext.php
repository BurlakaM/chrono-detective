<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Tracing;

/**
 * Ідентифікатор трасування поточного запиту чи повідомлення (формат W3C Trace Context: 32 hex).
 * Він проходить HTTP, outbox і RabbitMQ, тож один шлях гравця видно в логах усіх сервісів.
 */
final class TraceContext
{
    private const string ID = '/^[0-9a-f]{32}$/';
    private const string TRACEPARENT = '/^00-([0-9a-f]{32})-[0-9a-f]{16}-[0-9a-f]{2}$/';

    private ?string $traceId = null;

    /** Початок вхідного HTTP-запиту: продовжуємо чужий трейс або починаємо новий. */
    public function beginFromHeader(?string $traceparent): void
    {
        $matches = [];
        $found = $traceparent !== null && preg_match(self::TRACEPARENT, $traceparent, $matches) === 1 ? $matches[1] : null;
        $this->join($found);
    }

    /** Початок обробки повідомлення, яке принесло свій trace id. */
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

    /** Поза запитом (консольна команда) трейс створюється при першому зверненні. */
    public function traceId(): string
    {
        return $this->traceId ??= bin2hex(random_bytes(16));
    }

    /** Заголовок для внутрішніх HTTP-викликів: наступний сервіс продовжить той самий трейс. */
    public function traceparent(): string
    {
        return \sprintf('00-%s-%s-01', $this->traceId(), bin2hex(random_bytes(8)));
    }
}
