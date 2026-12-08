<?php

declare(strict_types=1);

namespace App\Simulation\Domain;

use App\Shared\Domain\AggregateRoot;
use App\Shared\Domain\DomainEvent;
use App\Simulation\Domain\Event\CaseStarted;
use App\Simulation\Domain\Event\CrimeCommitted;
use App\Simulation\Domain\Event\PersonActed;
use App\Simulation\Domain\Event\PersonMoved;
use App\Simulation\Domain\Event\TimeAdvanced;
use App\Simulation\Domain\Exception\CaseAlreadyFinished;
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

    /** Прокручує час уперед, але не далі кінця доби сценарію. */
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
            // Дія персонажа стан світу не змінює, це лише слід для розслідування.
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

        if ($isCrimeTime) {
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
