<?php

declare(strict_types=1);

namespace App\Simulation\Domain\Scenario;

use App\Shared\Domain\Payload;
use App\Simulation\Domain\Exception\InvalidScenario;
use App\Simulation\Domain\GameTime;

final readonly class RoutineSlot
{
    /**
     * @param non-empty-list<string> $places
     * @param list<string>           $activities
     */
    private function __construct(
        public GameTime $at,
        public array $places,
        public array $activities,
    ) {
    }

    public static function fromPayload(Payload $payload): self
    {
        $places = $payload->strings('places');
        if ($places === []) {
            throw InvalidScenario::because('a routine slot needs at least one place.');
        }

        return new self(GameTime::fromString($payload->string('at')), $places, $payload->strings('activities'));
    }

    /** @return array<string, mixed> */
    public function toPayload(): array
    {
        return ['at' => $this->at->toString(), 'places' => $this->places, 'activities' => $this->activities];
    }
}
