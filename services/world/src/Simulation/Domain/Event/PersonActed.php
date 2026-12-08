<?php

declare(strict_types=1);

namespace App\Simulation\Domain\Event;

use App\Shared\Domain\DomainEvent;
use App\Shared\Domain\Payload;
use App\Simulation\Domain\GameTime;

final readonly class PersonActed implements DomainEvent
{
    public function __construct(
        public string $personId,
        public string $activity,
        public string $locationId,
        public GameTime $time,
    ) {
    }

    public static function eventType(): string
    {
        return 'world.person_acted.v1';
    }

    public function toPayload(): array
    {
        return [
            'personId' => $this->personId,
            'activity' => $this->activity,
            'location' => $this->locationId,
            'time' => $this->time->toString(),
        ];
    }

    public static function fromPayload(Payload $payload): self
    {
        return new self(
            $payload->string('personId'),
            $payload->string('activity'),
            $payload->string('location'),
            GameTime::fromString($payload->string('time')),
        );
    }
}
