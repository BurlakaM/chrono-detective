<?php

declare(strict_types=1);

namespace App\Simulation\Domain;

use App\Shared\Domain\DomainEvent;
use App\Simulation\Domain\Event\CaseStarted;
use App\Simulation\Domain\Event\PersonActed;
use App\Simulation\Domain\Event\PersonMoved;
use App\Simulation\Domain\Scenario\Location;
use App\Simulation\Domain\Scenario\Person;

/**
 * What each character knows and can tell: their own actions and whom they saw.
 * Everyone remembers where they were and what they did at the moment of the crime. The culprit gets an alibi of the
 * same shape instead of the truth: neither a witness nor the player can tell it apart by the memory alone.
 */
final readonly class WitnessKnowledge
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

        $witnesses = [];
        foreach ($scenario->people as $person) {
            if ($person->id === $scenario->crime->victimId) {
                continue;
            }
            $witnesses[] = [
                'personId' => $person->id,
                'facts' => self::factsOf($person, $history, $started),
            ];
        }

        return [
            'scenarioId' => $scenario->id,
            'locations' => array_map(static fn (Location $l): array => $l->toPayload(), $scenario->locations),
            'people' => array_map(
                static fn (Person $p): array => ['id' => $p->id, 'name' => $p->name, 'persona' => $p->persona],
                $scenario->people,
            ),
            'witnesses' => $witnesses,
        ];
    }

    /**
     * @param list<DomainEvent> $history
     *
     * @return list<array<string, string|null>>
     */
    private static function factsOf(Person $person, array $history, CaseStarted $started): array
    {
        $scenario = $started->scenario;
        $crime = $scenario->crime;
        $isCulprit = $person->id === $started->culpritId;

        // The moment the "dark" interval at the crime scene begins.
        $dark = static fn (string $locationId, int $minutes): bool => $locationId === $crime->locationId && $minutes >= $crime->at->minutes;

        $facts = [];
        foreach (self::ownMoments($person->id, $history) as $key => [$time, $locationId, $activity]) {
            if ($isCulprit && ($dark($locationId, $time) || $activity === ($crime->preparations[$person->id] ?? null))) {
                continue;
            }
            $facts[$key] = [
                'time' => $time,
                'kind' => 'self',
                'locationId' => $locationId,
                'subjectId' => null,
                'activity' => $activity,
            ];
        }

        // Everyone remembers the moment of the crime: otherwise whoever does would be the culprit.
        $alibi = $isCulprit ? ($crime->alibis[$person->id] ?? null) : null;
        $whereabouts = $isCulprit ? $alibi?->locationId : self::locationAt($person->id, $crime->at->minutes, $history, $scenario->start->minutes, $scenario->end->minutes);
        if ($whereabouts !== null) {
            $facts = array_filter($facts, static fn (array $fact): bool => $fact['time'] !== $crime->at->minutes);
            $facts['crime-time'] = [
                'time' => $crime->at->minutes,
                'kind' => 'self',
                'locationId' => $whereabouts,
                'subjectId' => null,
                'activity' => $person->evening[$whereabouts] ?? $alibi?->activity,
            ];
        }

        foreach (self::sightings($person->id, $history, $scenario->start->minutes, $scenario->end->minutes) as $key => [$time, $locationId, $otherId]) {
            if ($dark($locationId, $time)) {
                continue;
            }
            $facts['saw-'.$key] = [
                'time' => $time,
                'kind' => 'saw',
                'locationId' => $locationId,
                'subjectId' => $otherId,
                'activity' => null,
            ];
        }

        uasort($facts, static fn (array $a, array $b): int => [$a['time'], $a['kind'], $a['subjectId']] <=> [$b['time'], $b['kind'], $b['subjectId']]);

        $result = [];
        $index = 0;
        foreach ($facts as $fact) {
            $result[] = ['id' => $person->id.'-'.++$index, ...$fact, 'time' => GameTime::fromMinutes((int) $fact['time'])->toString()];
        }

        return $result;
    }

    /** @param list<DomainEvent> $history */
    private static function locationAt(string $personId, int $minutes, array $history, int $dayStart, int $dayEnd): ?string
    {
        foreach (self::stays($history, $dayStart, $dayEnd)[$personId] ?? [] as [$from, $to, $locationId]) {
            if ($from <= $minutes && $minutes < $to) {
                return $locationId;
            }
        }

        return null;
    }

    /**
     * @param list<DomainEvent> $history
     *
     * @return array<string, array{int, string, string|null}> key => [minutes, place, action]
     */
    private static function ownMoments(string $personId, array $history): array
    {
        $moments = [];
        foreach ($history as $event) {
            if (($event instanceof PersonMoved || $event instanceof PersonActed) && $event->personId === $personId) {
                $locationId = $event instanceof PersonMoved ? $event->toLocationId : $event->locationId;
                $key = $event->time->minutes.'|'.$locationId;
                $moments[$key] = [
                    $event->time->minutes,
                    $locationId,
                    $event instanceof PersonActed ? $event->activity : ($moments[$key][2] ?? null),
                ];
            }
        }

        return $moments;
    }

    /**
     * Meetings: who shared a place with the character and when (when the later of the two arrived).
     *
     * @param list<DomainEvent> $history
     *
     * @return array<string, array{int, string, string}> key => [minutes, place, whom they saw]
     */
    private static function sightings(string $personId, array $history, int $dayStart, int $dayEnd): array
    {
        $stays = self::stays($history, $dayStart, $dayEnd);
        $mine = $stays[$personId] ?? [];

        $sightings = [];
        foreach ($stays as $otherId => $otherStays) {
            if ($otherId === $personId) {
                continue;
            }
            foreach ($mine as [$from, $to, $locationId]) {
                foreach ($otherStays as [$otherFrom, $otherTo, $otherLocation]) {
                    $meetAt = max($from, $otherFrom);
                    if ($locationId === $otherLocation && $meetAt < min($to, $otherTo) && $meetAt > $dayStart) {
                        $sightings[$meetAt.'|'.$locationId.'|'.$otherId] = [$meetAt, $locationId, $otherId];
                    }
                }
            }
        }

        return $sightings;
    }

    /**
     * @param list<DomainEvent> $history
     *
     * @return array<string, list<array{int, int, string}>> personId => intervals [from, to, place]
     */
    private static function stays(array $history, int $dayStart, int $dayEnd): array
    {
        $started = $history[0];
        \assert($started instanceof CaseStarted);

        $current = [];
        $stays = [];
        foreach ($started->scenario->people as $person) {
            $current[$person->id] = [$person->home, $dayStart];
            $stays[$person->id] = [];
        }

        foreach ($history as $event) {
            if (!$event instanceof PersonMoved) {
                continue;
            }
            [$locationId, $since] = $current[$event->personId];
            $stays[$event->personId][] = [$since, $event->time->minutes, $locationId];
            $current[$event->personId] = [$event->toLocationId, $event->time->minutes];
        }
        foreach ($current as $personId => [$locationId, $since]) {
            $stays[$personId][] = [$since, $dayEnd, $locationId];
        }

        return $stays;
    }
}
