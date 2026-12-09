<?php

declare(strict_types=1);

namespace App\Simulation\Domain\Scenario;

use App\Shared\Domain\Payload;
use App\Simulation\Domain\Exception\InvalidScenario;
use App\Simulation\Domain\GameTime;

final readonly class Scenario
{
    /**
     * @param list<Location> $locations
     * @param list<Person>   $people
     */
    private function __construct(
        public string $id,
        public string $title,
        public GameTime $start,
        public GameTime $end,
        public int $tickMinutes,
        public array $locations,
        public array $people,
        public CrimePlan $crime,
    ) {
    }

    public static function fromPayload(Payload $payload): self
    {
        $scenario = new self(
            $payload->string('id'),
            $payload->string('title'),
            GameTime::fromString($payload->string('start')),
            GameTime::fromString($payload->string('end')),
            $payload->int('tickMinutes'),
            array_map(Location::fromPayload(...), $payload->objects('locations')),
            array_map(Person::fromPayload(...), $payload->objects('people')),
            CrimePlan::fromPayload($payload->object('crime')),
        );
        $scenario->assertDayAndPeople();
        $scenario->assertCrime();

        return $scenario;
    }

    public function personName(string $personId): string
    {
        return array_find($this->people, static fn (Person $p): bool => $p->id === $personId)->name ?? $personId;
    }

    public function locationName(string $locationId): string
    {
        return array_find($this->locations, static fn (Location $l): bool => $l->id === $locationId)->name ?? $locationId;
    }

    /** @return array<string, mixed> */
    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'start' => $this->start->toString(),
            'end' => $this->end->toString(),
            'tickMinutes' => $this->tickMinutes,
            'locations' => array_map(static fn (Location $l): array => $l->toPayload(), $this->locations),
            'people' => array_map(static fn (Person $p): array => $p->toPayload(), $this->people),
            'crime' => $this->crime->toPayload(),
        ];
    }

    /** @return list<string> */
    private function locationIds(): array
    {
        return array_map(static fn (Location $l): string => $l->id, $this->locations);
    }

    /** @return list<string> */
    private function personIds(): array
    {
        return array_map(static fn (Person $p): string => $p->id, $this->people);
    }

    private function assertDayAndPeople(): void
    {
        if ($this->tickMinutes < 1 || !$this->start->isBefore($this->end)) {
            throw InvalidScenario::because('the day must have a positive length and tick.');
        }
        $this->assertOnTickGrid($this->end);

        if ($this->locationIds() !== array_unique($this->locationIds()) || $this->personIds() !== array_unique($this->personIds())) {
            throw InvalidScenario::because('location and person ids must be unique.');
        }

        foreach ($this->people as $person) {
            $visited = [$person->home];
            foreach ($person->routine as $slot) {
                $this->assertOnTickGrid($slot->at);
                $visited = [...$visited, ...$slot->places];
            }
            if (array_diff($visited, $this->locationIds()) !== []) {
                throw InvalidScenario::because(\sprintf('"%s" visits an unknown location.', $person->id));
            }
        }
    }

    private function assertCrime(): void
    {
        $crime = $this->crime;
        $this->assertOnTickGrid($crime->at);
        $this->assertOnTickGrid($crime->preparationAt);

        if (!\in_array($crime->locationId, $this->locationIds(), true)) {
            throw InvalidScenario::because('the crime location is unknown.');
        }
        if (array_diff([$crime->victimId, ...$crime->suspects], $this->personIds()) !== []) {
            throw InvalidScenario::because('the victim and suspects must be people of the scenario.');
        }
        if (\in_array($crime->victimId, $crime->suspects, true)) {
            throw InvalidScenario::because('the victim cannot be a suspect.');
        }
        if (array_diff($crime->suspects, array_keys($crime->preparations)) !== []) {
            throw InvalidScenario::because('every suspect needs a preparation activity.');
        }
        if ($crime->traces !== [] && array_diff($crime->suspects, array_keys($crime->traces)) !== []) {
            throw InvalidScenario::because('traces must be given for every suspect or for none.');
        }
        if ($crime->alibis !== [] && array_diff($crime->suspects, array_keys($crime->alibis)) !== []) {
            throw InvalidScenario::because('alibis must be given for every suspect or for none.');
        }
        foreach ($crime->alibis as $alibi) {
            if (!\in_array($alibi->locationId, $this->locationIds(), true)) {
                throw InvalidScenario::because('an alibi names an unknown location.');
            }
        }
        if (!$crime->preparationAt->isBefore($crime->at)) {
            throw InvalidScenario::because('preparation must happen before the crime.');
        }
        foreach ($this->people as $person) {
            if (\in_array($crime->locationId, $person->possiblePlacesAt($crime->at), true)) {
                throw InvalidScenario::because(\sprintf('"%s" could walk in on the crime.', $person->id));
            }
        }
    }

    private function assertOnTickGrid(GameTime $time): void
    {
        $offset = $time->minutes - $this->start->minutes;
        if ($offset <= 0 || $time->minutes > $this->end->minutes || $offset % $this->tickMinutes !== 0) {
            throw InvalidScenario::because(\sprintf('time %s does not match any tick of the day.', $time->toString()));
        }
    }
}
