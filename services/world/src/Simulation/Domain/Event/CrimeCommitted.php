<?php

declare(strict_types=1);

namespace App\Simulation\Domain\Event;

use App\Shared\Domain\DomainEvent;
use App\Shared\Domain\Payload;
use App\Simulation\Domain\GameTime;

final readonly class CrimeCommitted implements DomainEvent
{
    public function __construct(
        public string $culpritId,
        public string $victimId,
        public string $locationId,
        public GameTime $time,
    ) {
    }

    public static function eventType(): string
    {
        return 'world.crime_committed.v1';
    }

    public function toPayload(): array
    {
        return [
            'culpritId' => $this->culpritId,
            'victimId' => $this->victimId,
            'location' => $this->locationId,
            'time' => $this->time->toString(),
        ];
    }

    public static function fromPayload(Payload $payload): self
    {
        return new self(
            $payload->string('culpritId'),
            $payload->string('victimId'),
            $payload->string('location'),
            GameTime::fromString($payload->string('time')),
        );
    }
}
