<?php

declare(strict_types=1);

namespace App\Simulation\Domain\Scenario;

use App\Shared\Domain\Payload;
use App\Simulation\Domain\GameTime;

final readonly class Person
{
    /**
     * @param list<RoutineSlot>     $routine
     * @param array<string, string> $evening locationId => what the person does there at the moment of the crime
     */
    private function __construct(
        public string $id,
        public string $name,
        public string $persona,
        public string $home,
        public array $routine,
        public array $evening,
    ) {
    }

    public static function fromPayload(Payload $payload): self
    {
        return new self(
            $payload->string('id'),
            $payload->string('name'),
            $payload->optionalString('persona') ?? 'Speaks plainly and honestly.',
            $payload->string('home'),
            array_map(RoutineSlot::fromPayload(...), $payload->objects('routine')),
            $payload->optionalStringMap('evening'),
        );
    }

    public function slotStartingAt(GameTime $time): ?RoutineSlot
    {
        return array_find($this->routine, static fn (RoutineSlot $slot): bool => $slot->at->equals($time));
    }

    /** @return non-empty-list<string> where the character may be at the given time according to the schedule */
    public function possiblePlacesAt(GameTime $time): array
    {
        $places = [$this->home];
        $latest = null;
        foreach ($this->routine as $slot) {
            if (!$time->isBefore($slot->at) && ($latest === null || $latest->isBefore($slot->at))) {
                $latest = $slot->at;
                $places = $slot->places;
            }
        }

        return $places;
    }

    /** @return array<string, mixed> */
    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'persona' => $this->persona,
            'home' => $this->home,
            'routine' => array_map(static fn (RoutineSlot $slot): array => $slot->toPayload(), $this->routine),
            'evening' => $this->evening,
        ];
    }
}
