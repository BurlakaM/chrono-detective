<?php

declare(strict_types=1);

namespace App\Simulation\Domain;

use App\Shared\Domain\DomainEvent;
use App\Simulation\Domain\Event\CaseStarted;
use App\Simulation\Domain\Event\CrimeCommitted;
use App\Simulation\Domain\Event\PersonActed;
use App\Simulation\Domain\Event\PersonMoved;
use App\Simulation\Domain\Scenario\Location;
use App\Simulation\Domain\Scenario\Person;

/**
 * What can be learned about the day outside world: without the solution.
 * The crime scene is "dark" from the moment of the crime: nobody saw who came or went.
 */
final readonly class PublicRecord
{
    /**
     * @param list<DomainEvent> $history
     *
     * @return array<string, mixed>
     */
    public static function fromHistory(array $history): array
    {
        $started = ($history[0] ?? null) instanceof CaseStarted
            ? $history[0]
            : throw new \LogicException('A case stream must begin with CaseStarted.');
        $scenario = $started->scenario;
        $crime = $scenario->crime;

        $observations = [];
        // The scene is "dark" only if the crime really happened: a branch may have prevented it.
        $crimeHappened = array_any($history, static fn (DomainEvent $e): bool => $e instanceof CrimeCommitted);
        foreach ($history as $event) {
            [$personId, $locationId, $time, $activity] = match (true) {
                $event instanceof PersonMoved => [$event->personId, $event->toLocationId, $event->time, null],
                $event instanceof PersonActed => [$event->personId, $event->locationId, $event->time, $event->activity],
                default => [null, null, null, null],
            };
            if ($personId === null) {
                continue;
            }
            if ($crimeHappened && $locationId === $crime->locationId && !$time->isBefore($crime->at)) {
                continue;
            }

            // Arriving and acting at the same moment make one observation.
            $key = $time->toString().'|'.$personId.'|'.$locationId;
            $observations[$key] = [
                'time' => $time->toString(),
                'locationId' => $locationId,
                'personId' => $personId,
                'activity' => $activity ?? $observations[$key]['activity'] ?? null,
            ];
        }

        return [
            'scenarioId' => $scenario->id,
            'title' => $scenario->title,
            'start' => $scenario->start->toString(),
            'end' => $scenario->end->toString(),
            'locations' => array_map(static fn (Location $l): array => $l->toPayload(), $scenario->locations),
            'people' => array_map(static fn (Person $p): array => ['id' => $p->id, 'name' => $p->name], $scenario->people),
            'crime' => [
                'victimId' => $crime->victimId,
                'locationId' => $crime->locationId,
                'time' => $crime->at->toString(),
                'trace' => $crime->traces[$started->culpritId] ?? null,
            ],
            'observations' => array_values($observations),
        ];
    }
}
