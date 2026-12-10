<?php

declare(strict_types=1);

namespace App\Shared\Domain;

interface DomainEvent
{
    /** Stable versioned name, this is what the event store keeps. */
    public static function eventType(): string;

    /** @return array<string, mixed> */
    public function toPayload(): array;

    public static function fromPayload(Payload $payload): self;
}
