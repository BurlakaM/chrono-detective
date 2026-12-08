<?php

declare(strict_types=1);

namespace App\Tests\Unit\Simulation;

use App\Shared\Domain\Payload;
use App\Simulation\Domain\Exception\InvalidScenario;
use App\Simulation\Domain\Scenario\Scenario;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ScenarioTest extends TestCase
{
    /** @param array<string, mixed> $crimeChange */
    #[DataProvider('brokenCrimes')]
    public function test_rejects_a_broken_crime(array $crimeChange, string $reason): void
    {
        $data = Scenarios::clockmakerData();
        self::assertIsArray($data['crime']);
        $data['crime'] = array_replace($data['crime'], $crimeChange);

        $this->expectException(InvalidScenario::class);
        $this->expectExceptionMessage($reason);
        Scenario::fromPayload(new Payload($data));
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function brokenCrimes(): iterable
    {
        yield 'victim among suspects' => [['suspects' => ['matvii']], 'victim cannot be a suspect'];
        yield 'stranger as suspect' => [['suspects' => ['nobody']], 'must be people of the scenario'];
        yield 'time between ticks' => [['at' => '21:10'], 'does not match any tick'];
        yield 'bystander on the scene' => [['location' => 'library'], 'could walk in on the crime'];
    }
}
