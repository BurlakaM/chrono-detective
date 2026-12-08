<?php

declare(strict_types=1);

namespace App\Shared\Domain;

interface DomainEvent
{
    /** Стабільна назва з версією, саме вона зберігається в event store. */
    public static function eventType(): string;

    /** @return array<string, mixed> */
    public function toPayload(): array;

    public static function fromPayload(Payload $payload): self;
}
