<?php

declare(strict_types=1);

namespace App\Simulation\Domain;

use App\Shared\Domain\AggregateRoot;
use App\Shared\Domain\DomainEvent;
use App\Simulation\Domain\Event\CaseStarted;
use App\Simulation\Domain\Event\CrimeCommitted;
use App\Simulation\Domain\Event\InterventionApplied;
use App\Simulation\Domain\Event\PersonActed;
use App\Simulation\Domain\Event\PersonMoved;
use App\Simulation\Domain\Event\TimeAdvanced;
use App\Simulation\Domain\Exception\CaseAlreadyFinished;
use App\Simulation\Domain\Exception\InvalidIntervention;
use App\Simulation\Domain\Scenario\Person;
use App\Simulation\Domain\Scenario\Scenario;

final class CaseWorld extends AggregateRoot
{
    private CaseId $id;
    private Scenario $scenario;
    private SeededRandom $random;
    private string $culpritId;
    private GameTime $now;
    private bool $crimeCommitted = false;

    /** @var array<string, string> personId => locationId */
    private array $positions = [];

    /** @var array<string, array<string, string>> time => personId => locationId */
    private array $interventions = [];

    public static function start(CaseId $id, Scenario $scenario, int $seed): self
    {
        $culpritId = (new SeededRandom($seed))->pick('culprit', $scenario->crime->suspects);

        $world = new self();
        $world->recordThat(new CaseStarted($id, $seed, $culpritId, $scenario));

        return $world;
    }

    public function id(): CaseId
    {
        return $this->id;
    }

    public function now(): GameTime
    {
        return $this->now;
    }

    public function isFinished(): bool
    {
        return !$this->now->isBefore($this->scenario->end);
    }

    /**
     * Intervention in the next tick: the character goes where the player says instead of following the routine.
     * Called on a branch that has just forked from the main timeline.
     */
    public function intervene(string $personId, string $locationId): void
    {
        if ($this->isFinished()) {
            throw CaseAlreadyFinished::withId($this->id);
        }
        if (!isset($this->positions[$personId])) {
            throw InvalidIntervention::because('unknown person.');
        }
        if (array_find($this->scenario->locations, static fn ($l): bool => $l->id === $locationId) === null) {
            throw InvalidIntervention::because('unknown location.');
        }
        $at = $this->now->plus($this->scenario->tickMinutes);
        if ($this->scenario->crime->at->isBefore($at)) {
            throw InvalidIntervention::because('the crime has already happened by then.');
        }

        $this->recordThat(new InterventionApplied($personId, $locationId, $at));
    }

    /** Moves time forward, but not past the end of the scenario's day. */
    public function advance(int $ticks): void
    {
        if ($ticks < 1) {
            throw new \InvalidArgumentException('Ticks must be a positive number.');
        }
        if ($this->isFinished()) {
            throw CaseAlreadyFinished::withId($this->id);
        }

        for ($i = 0; $i < $ticks && !$this->isFinished(); ++$i) {
            $this->tick();
        }
    }

    protected function apply(DomainEvent $event): void
    {
        match (true) {
            $event instanceof CaseStarted => $this->applyCaseStarted($event),
            $event instanceof TimeAdvanced => $this->applyTimeAdvanced($event),
            $event instanceof PersonMoved => $this->applyPersonMoved($event),
            $event instanceof CrimeCommitted => $this->applyCrimeCommitted(),
            $event instanceof InterventionApplied => $this->interventions[$event->time->toString()][$event->personId] = $event->locationId,
            // A character's action does not change the world state, it is only a trace for the investigation.
            $event instanceof PersonActed => null,
            default => throw new \LogicException(\sprintf('CaseWorld cannot apply "%s".', $event::class)),
        };
    }

    private function applyCaseStarted(CaseStarted $event): void
    {
        $this->id = $event->caseId;
        $this->scenario = $event->scenario;
        $this->random = new SeededRandom($event->seed);
        $this->culpritId = $event->culpritId;
        $this->now = $event->scenario->start;
        foreach ($event->scenario->people as $person) {
            $this->positions[$person->id] = $person->home;
        }
    }

    private function applyTimeAdvanced(TimeAdvanced $event): void
    {
        $this->now = $event->time;
    }

    private function applyPersonMoved(PersonMoved $event): void
    {
        $this->positions[$event->personId] = $event->toLocationId;
    }

    private function applyCrimeCommitted(): void
    {
        $this->crimeCommitted = true;
    }

    private function tick(): void
    {
        $time = $this->now->plus($this->scenario->tickMinutes);
        $this->recordThat(new TimeAdvanced($time));

        $crime = $this->scenario->crime;
        $isCrimeTime = $time->equals($crime->at);

        foreach ($this->scenario->people as $person) {
            if ($this->crimeCommitted && $person->id === $crime->victimId) {
                continue;
            }
            $forced = $this->interventions[$time->toString()][$person->id] ?? null;
            if ($forced !== null) {
                $this->move($person->id, $forced, $time);

                continue;
            }
            if ($isCrimeTime && ($person->id === $crime->victimId || $person->id === $this->culpritId)) {
                $this->move($person->id, $crime->locationId, $time);

                continue;
            }
            $this->followRoutine($person, $time);
        }

        if ($time->equals($crime->preparationAt)) {
            $this->recordThat(new PersonActed(
                $this->culpritId,
                $crime->preparations[$this->culpritId],
                $this->positions[$this->culpritId],
                $time,
            ));
        }

        // If the player led the culprit or the victim away in time, there is no crime.
        if ($isCrimeTime && $this->positions[$this->culpritId] === $crime->locationId && $this->positions[$crime->victimId] === $crime->locationId) {
            $this->recordThat(new CrimeCommitted($this->culpritId, $crime->victimId, $crime->locationId, $time));
        }
    }

    private function followRoutine(Person $person, GameTime $time): void
    {
        $slot = $person->slotStartingAt($time);
        if ($slot === null) {
            return;
        }

        $key = $person->id.'@'.$time->toString();
        $this->move($person->id, $this->random->pick('place:'.$key, $slot->places), $time);

        if ($slot->activities !== []) {
            $this->recordThat(new PersonActed(
                $person->id,
                $this->random->pick('activity:'.$key, $slot->activities),
                $this->positions[$person->id],
                $time,
            ));
        }
    }

    private function move(string $personId, string $locationId, GameTime $time): void
    {
        $from = $this->positions[$personId];
        if ($from !== $locationId) {
            $this->recordThat(new PersonMoved($personId, $from, $locationId, $time));
        }
    }
}
