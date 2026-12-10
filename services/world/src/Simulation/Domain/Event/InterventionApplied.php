<?php

declare(strict_types=1);

namespace App\Simulation\Domain\Event;

use App\Shared\Domain\DomainEvent;
use App\Shared\Domain\Payload;
use App\Simulation\Domain\GameTime;

/** The player meddled with the past: at this moment the character ends up elsewhere. Exists in branches only. */
final readonly class InterventionApplied implements DomainEvent
{
    public function __construct(
        public string $personId,
        public string $locationId,
        public GameTime $time,
    ) {
    }

    public static function eventType(): string
    {
        return 'world.intervention_applied.v1';
    }

    public function toPayload(): array
    {
        return ['personId' => $this->personId, 'locationId' => $this->locationId, 'time' => $this->time->toString()];
    }

    public static function fromPayload(Payload $payload): self
    {
        return new self(
            $payload->string('personId'),
            $payload->string('locationId'),
            GameTime::fromString($payload->string('time')),
        );
    }
}
