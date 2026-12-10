<?php

declare(strict_types=1);

namespace App\Tests\Unit\Simulation;

use App\Simulation\Domain\CaseId;
use App\Simulation\Domain\CaseWorld;
use App\Simulation\Domain\Event\CaseStarted;
use App\Simulation\Domain\WitnessKnowledge;
use PHPUnit\Framework\TestCase;

final class WitnessKnowledgeTest extends TestCase
{
    public function test_victim_is_not_a_witness(): void
    {
        $ids = array_column($this->knowledge(42)['witnesses'], 'personId');

        self::assertNotContains('matvii', $ids);
        self::assertCount(4, $ids);
    }

    public function test_culprit_gets_the_alibi_and_no_trace_of_the_crime(): void
    {
        for ($seed = 1; $seed <= 30; ++$seed) {
            $culprit = $this->culprit($seed);
            $facts = $this->factsOf($culprit, $seed);
            $encoded = json_encode($facts, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE);

            self::assertNotContains('workshop', array_column($facts, 'locationId'), "seed $seed");
            self::assertContains('21:15', array_column($facts, 'time'), "seed $seed");
            self::assertStringNotContainsString('a key with a brass tag', $encoded);
            self::assertStringNotContainsString('white residue', $encoded);
            self::assertStringNotContainsString('slipped an IOU', $encoded);
            self::assertStringNotContainsString('torn piece', $encoded);
        }
    }

    public function test_innocent_suspect_keeps_the_true_account_of_the_evening(): void
    {
        $seed = 42;
        $innocent = array_values(array_diff(['olena', 'taras', 'ivanna'], [$this->culprit($seed)]))[0];

        $facts = $this->factsOf($innocent, $seed);

        self::assertNotEmpty($facts);
        self::assertNotContains('workshop', array_column($facts, 'locationId'));
    }

    public function test_every_witness_remembers_the_crime_time_in_the_same_shape(): void
    {
        $scenario = Scenarios::clockmaker();
        for ($seed = 1; $seed <= 60; ++$seed) {
            foreach ($this->knowledge($seed)['witnesses'] as $witness) {
                $atCrime = array_values(array_filter($witness['facts'], static fn (array $f): bool => $f['time'] === '21:15' && $f['kind'] === 'self'));

                self::assertCount(1, $atCrime, "seed $seed, {$witness['personId']}");
                self::assertNotEmpty($atCrime[0]['activity'], "seed $seed, {$witness['personId']} in {$atCrime[0]['locationId']}");
                self::assertNotSame('workshop', $atCrime[0]['locationId']);
            }
        }
        foreach ($scenario->crime->alibis as $personId => $alibi) {
            $person = array_find($scenario->people, static fn ($p): bool => $p->id === $personId);
            self::assertSame($alibi->activity, $person?->evening[$alibi->locationId] ?? null, $personId);
        }
    }

    public function test_every_place_a_witness_may_be_at_the_crime_time_has_an_activity(): void
    {
        $scenario = Scenarios::clockmaker();
        foreach ($scenario->people as $person) {
            if ($person->id === $scenario->crime->victimId) {
                continue;
            }
            foreach ($person->possiblePlacesAt($scenario->crime->at) as $place) {
                self::assertArrayHasKey($place, $person->evening, $person->id);
            }
        }
    }

    public function test_nobody_saw_anyone_in_the_dark_workshop(): void
    {
        for ($seed = 1; $seed <= 30; ++$seed) {
            foreach ($this->knowledge($seed)['witnesses'] as $witness) {
                foreach ($witness['facts'] as $fact) {
                    self::assertFalse($fact['locationId'] === 'workshop' && $fact['time'] >= '21:15', "seed $seed");
                }
            }
        }
    }

    public function test_fact_ids_are_unique_per_witness_and_sorted_by_time(): void
    {
        foreach ($this->knowledge(7)['witnesses'] as $witness) {
            $ids = array_column($witness['facts'], 'id');
            $times = array_column($witness['facts'], 'time');
            $sorted = $times;
            sort($sorted);

            self::assertSame($ids, array_values(array_unique($ids)));
            self::assertSame($sorted, $times);
        }
    }

    /** @return array{people: list<array<string, string>>, witnesses: list<array{personId: string, facts: list<array<string, string|null>>}>} */
    private function knowledge(int $seed): array
    {
        $world = CaseWorld::start(CaseId::fromString('0199a000-0000-7000-8000-000000000004'), Scenarios::clockmaker(), $seed);
        $world->advance(\PHP_INT_MAX);
        /** @var array{people: list<array<string, string>>, witnesses: list<array{personId: string, facts: list<array<string, string|null>>}>} $knowledge */
        $knowledge = WitnessKnowledge::fromHistory($world->releaseEvents());

        return $knowledge;
    }

    private function culprit(int $seed): string
    {
        $started = CaseWorld::start(CaseId::fromString('0199a000-0000-7000-8000-000000000004'), Scenarios::clockmaker(), $seed)->releaseEvents()[0];
        self::assertInstanceOf(CaseStarted::class, $started);

        return $started->culpritId;
    }

    /** @return list<array<string, string|null>> */
    private function factsOf(string $personId, int $seed): array
    {
        foreach ($this->knowledge($seed)['witnesses'] as $witness) {
            if ($witness['personId'] === $personId) {
                return $witness['facts'];
            }
        }
        self::fail('No such witness.');
    }
}
