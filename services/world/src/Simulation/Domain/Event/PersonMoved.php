<?php

declare(strict_types=1);

namespace App\Simulation\Domain\Event;

use App\Shared\Domain\DomainEvent;
use App\Shared\Domain\Payload;
use App\Simulation\Domain\GameTime;

final readonly class PersonMoved implements DomainEvent
{
    public function __construct(
        public string $personId,
        public string $fromLocationId,
        public string $toLocationId,
        public GameTime $time,
    ) {
    }

    public static function eventType(): string
    {
        return 'world.person_moved.v1';
    }

    public function toPayload(): array
    {
        return [
            'personId' => $this->personId,
            'from' => $this->fromLocationId,
            'to' => $this->toLocationId,
            'time' => $this->time->toString(),
        ];
    }

    public static function fromPayload(Payload $payload): self
    {
        return new self(
            $payload->string('personId'),
            $payload->string('from'),
            $payload->string('to'),
            GameTime::fromString($payload->string('time')),
        );
    }
}
