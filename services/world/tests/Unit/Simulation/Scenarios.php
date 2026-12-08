<?php

declare(strict_types=1);

namespace App\Tests\Unit\Simulation;

use App\Shared\Domain\Payload;
use App\Simulation\Domain\Scenario\Scenario;
use Symfony\Component\Yaml\Yaml;

final class Scenarios
{
    /** @return array<mixed> */
    public static function clockmakerData(): array
    {
        $data = Yaml::parseFile(__DIR__.'/../../../scenarios/clockmaker.yaml');

        return \is_array($data) ? $data : throw new \UnexpectedValueException('Broken scenario file.');
    }

    public static function clockmaker(): Scenario
    {
        return Scenario::fromPayload(new Payload(self::clockmakerData()));
    }
}
