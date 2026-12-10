<?php

declare(strict_types=1);

namespace App\Tests\Unit\Simulation;

use App\Shared\Domain\DomainEvent;
use App\Simulation\Domain\CaseId;
use App\Simulation\Domain\CaseWorld;
use App\Simulation\Domain\Event\CaseStarted;
use App\Simulation\Domain\Event\CrimeCommitted;
use App\Simulation\Domain\Event\PersonActed;
use App\Simulation\Domain\Event\PersonMoved;
use App\Simulation\Domain\Exception\CaseAlreadyFinished;
use App\Simulation\Domain\Exception\InvalidIntervention;
use PHPUnit\Framework\TestCase;

final class CaseWorldTest extends TestCase
{
    private const string ID = '0199a000-0000-7000-8000-000000000001';
    private const int WHOLE_DAY = 64;

    public function test_new_case_records_only_the_start(): void
    {
        $events = $this->start(1)->releaseEvents();

        self::assertCount(1, $events);
        self::assertInstanceOf(CaseStarted::class, $events[0]);
    }

    public function test_same_seed_gives_the_same_events(): void
    {
        self::assertSame($this->wholeDay(42), $this->wholeDay(42));
    }

    public function test_replayed_case_continues_exactly_like_an_uninterrupted_one(): void
    {
        $world = $this->start(42);
        $world->advance(20);
        $history = $world->releaseEvents();

        $replayed = CaseWorld::reconstitute($history);
        $replayed->advance(self::WHOLE_DAY);

        self::assertSame($this->wholeDay(42), $this->serialize([...$history, ...$replayed->releaseEvents()]));
    }

    public function test_events_survive_serialization(): void
    {
        $world = $this->start(7);
        $world->advance(self::WHOLE_DAY);

        foreach ($world->releaseEvents() as $event) {
            $restored = $event::fromPayload(new \App\Shared\Domain\Payload($event->toPayload()));
            self::assertEquals($event, $restored);
        }
    }

    public function test_different_seeds_can_choose_every_suspect(): void
    {
        $culprits = [];
        for ($seed = 1; $seed <= 50; ++$seed) {
            $started = $this->start($seed)->releaseEvents()[0];
            self::assertInstanceOf(CaseStarted::class, $started);
            $culprits[$started->culpritId] = true;
        }
        ksort($culprits);

        self::assertSame(['ivanna', 'olena', 'taras'], array_keys($culprits));
    }

    public function test_crime_happens_once_with_only_culprit_and_victim_on_the_scene(): void
    {
        for ($seed = 1; $seed <= 50; ++$seed) {
            $world = $this->start($seed);
            $world->advance(self::WHOLE_DAY);

            $positions = [];
            $crimes = [];
            foreach ($world->releaseEvents() as $event) {
                if ($event instanceof PersonMoved) {
                    $positions[$event->personId] = $event->toLocationId;
                }
                if ($event instanceof CrimeCommitted) {
                    $crimes[] = $event;
                    $present = array_keys($positions, $event->locationId, true);
                    self::assertEqualsCanonicalizing([$event->culpritId, $event->victimId], $present, "seed $seed");
                }
            }

            self::assertCount(1, $crimes, "seed $seed");
            self::assertSame('21:15', $crimes[0]->time->toString());
        }
    }

    public function test_culprit_leaves_a_preparation_trace_and_victim_stops_after_the_crime(): void
    {
        $world = $this->start(3);
        $world->advance(self::WHOLE_DAY);

        $culprit = null;
        $preparations = [];
        $crimeHappened = false;
        foreach ($world->releaseEvents() as $event) {
            if ($event instanceof CaseStarted) {
                $culprit = $event->culpritId;
            }
            if ($event instanceof PersonActed && $event->time->toString() === '17:00') {
                $preparations[] = $event->personId;
            }
            if ($crimeHappened && ($event instanceof PersonMoved || $event instanceof PersonActed)) {
                self::assertNotSame('matvii', $event->personId);
            }
            $crimeHappened = $crimeHappened || $event instanceof CrimeCommitted;
        }

        self::assertTrue($crimeHappened);
        self::assertSame([$culprit], $preparations);
    }

    public function test_time_stops_at_the_end_of_the_day(): void
    {
        $world = $this->start(1);
        $world->advance(\PHP_INT_MAX);

        self::assertSame('24:00', $world->now()->toString());
        $this->expectException(CaseAlreadyFinished::class);
        $world->advance(1);
    }

    public function test_diverting_the_culprit_at_crime_time_prevents_the_crime(): void
    {
        $culprit = $this->culpritOf(3);

        $branch = $this->branchAfter(3, 52, $culprit, 'library');

        self::assertSame([], array_filter($branch, static fn (DomainEvent $e): bool => $e instanceof CrimeCommitted));
        self::assertNotSame([], array_filter($branch, static fn (DomainEvent $e): bool => $e instanceof PersonMoved && $e->personId === 'matvii' && $e->time->toString() === '21:15'));
    }

    public function test_diverting_an_innocent_person_does_not_prevent_the_crime(): void
    {
        $innocent = array_values(array_diff(['olena', 'taras', 'ivanna'], [$this->culpritOf(3)]))[0];

        $branch = $this->branchAfter(3, 52, $innocent, 'library');

        self::assertCount(1, array_filter($branch, static fn (DomainEvent $e): bool => $e instanceof CrimeCommitted));
    }

    public function test_an_intervention_does_not_shift_the_fate_of_other_people(): void
    {
        $culprit = $this->culpritOf(3);
        $main = $this->start(3);
        $main->advance(self::WHOLE_DAY);

        $branch = $this->branchAfter(3, 52, $culprit, 'library');

        self::assertEquals($this->bystanders($main->releaseEvents(), $culprit), $this->bystanders($branch, $culprit));
    }

    public function test_cannot_intervene_after_the_crime(): void
    {
        $world = $this->start(3);
        $world->advance(53);

        $this->expectException(InvalidIntervention::class);
        $world->intervene('olena', 'library');
    }

    public function test_cannot_intervene_with_unknown_people_or_places(): void
    {
        $world = $this->start(3);
        $world->advance(10);

        try {
            $world->intervene('ghost', 'library');
            self::fail('Unknown person accepted.');
        } catch (InvalidIntervention) {
        }
        $this->expectException(InvalidIntervention::class);
        $world->intervene('olena', 'moon');
    }

    /**
     * @param list<DomainEvent> $events
     *
     * @return list<DomainEvent>
     */
    private function bystanders(array $events, string $culprit): array
    {
        return array_values(array_filter(
            $events,
            static fn (DomainEvent $e): bool => ($e instanceof PersonMoved || $e instanceof PersonActed)
                && !\in_array($e->personId, [$culprit, 'matvii'], true),
        ));
    }

    private function culpritOf(int $seed): string
    {
        $started = $this->start($seed)->releaseEvents()[0];
        self::assertInstanceOf(CaseStarted::class, $started);

        return $started->culpritId;
    }

    /**
     * Lives $ticks ticks, intervenes in the next one and runs to the end of the day (the full branch history).
     *
     * @return list<DomainEvent>
     */
    private function branchAfter(int $seed, int $ticks, string $personId, string $locationId): array
    {
        $world = $this->start($seed);
        $world->advance($ticks);
        $history = $world->releaseEvents();
        $world = CaseWorld::reconstitute($history);
        $world->intervene($personId, $locationId);
        $world->advance(self::WHOLE_DAY);

        return [...$history, ...$world->releaseEvents()];
    }

    private function start(int $seed): CaseWorld
    {
        return CaseWorld::start(CaseId::fromString(self::ID), Scenarios::clockmaker(), $seed);
    }

    /** @return list<array{string, array<string, mixed>}> */
    private function wholeDay(int $seed): array
    {
        $world = $this->start($seed);
        $world->advance(self::WHOLE_DAY);

        return $this->serialize($world->releaseEvents());
    }

    /**
     * @param list<DomainEvent> $events
     *
     * @return list<array{string, array<string, mixed>}>
     */
    private function serialize(array $events): array
    {
        return array_map(static fn (DomainEvent $e): array => [$e::eventType(), $e->toPayload()], $events);
    }
}
