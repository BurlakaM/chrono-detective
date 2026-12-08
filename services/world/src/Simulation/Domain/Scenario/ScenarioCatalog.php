<?php

declare(strict_types=1);

namespace App\Simulation\Domain\Scenario;

use App\Simulation\Domain\Exception\InvalidScenario;

interface ScenarioCatalog
{
    /** @throws InvalidScenario */
    public function get(string $scenarioId): Scenario;
}
