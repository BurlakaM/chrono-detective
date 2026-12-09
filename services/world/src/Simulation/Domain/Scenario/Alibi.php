<?php

declare(strict_types=1);

namespace App\Simulation\Domain\Scenario;

use App\Shared\Domain\Payload;
use App\Simulation\Domain\GameTime;

/** Що підозрюваний розповідає про момент злочину, якщо саме він винен. */
final readonly class Alibi
{
    public function __construct(
        public GameTime $at,
        public string $locationId,
        public string $activity,
    ) {
    }

    public static function fromPayload(Payload $payload): self
    {
        return new self(
            GameTime::fromString($payload->string('at')),
            $payload->string('location'),
            $payload->string('activity'),
        );
    }

    /** @return array<string, string> */
    public function toPayload(): array
    {
        return ['at' => $this->at->toString(), 'location' => $this->locationId, 'activity' => $this->activity];
    }
}
