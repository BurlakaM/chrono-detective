<?php

declare(strict_types=1);

namespace App\Simulation\Application\Command\StartCase;

use App\Simulation\Domain\CaseId;
use App\Simulation\Domain\CaseWorld;
use App\Simulation\Domain\CaseWorldRepository;
use App\Simulation\Domain\Scenario\ScenarioCatalog;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final readonly class StartCaseHandler
{
    public function __construct(
        private ScenarioCatalog $scenarios,
        private CaseWorldRepository $worlds,
    ) {
    }

    public function __invoke(StartCaseCommand $command): void
    {
        $this->worlds->save(CaseWorld::start(
            CaseId::fromString($command->caseId),
            $this->scenarios->get($command->scenarioId),
            $command->seed,
        ));
    }
}
