<?php

declare(strict_types=1);

namespace App\Simulation\Domain\Event;

use App\Shared\Domain\DomainEvent;
use App\Shared\Domain\Payload;
use App\Simulation\Domain\GameTime;

final readonly class TimeAdvanced implements DomainEvent
{
    public function __construct(public GameTime $time)
    {
    }

    public static function eventType(): string
    {
        return 'world.time_advanced.v1';
    }

    public function toPayload(): array
    {
        return ['time' => $this->time->toString()];
    }

    public static function fromPayload(Payload $payload): self
    {
        return new self(GameTime::fromString($payload->string('time')));
    }
}
