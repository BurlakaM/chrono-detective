<?php

declare(strict_types=1);

namespace App\Simulation\Application\Command\AdvanceTime;

use App\Simulation\Domain\CaseId;
use App\Simulation\Domain\CaseWorldRepository;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final readonly class AdvanceTimeHandler
{
    public function __construct(private CaseWorldRepository $worlds)
    {
    }

    public function __invoke(AdvanceTimeCommand $command): void
    {
        $world = $this->worlds->get(CaseId::fromString($command->caseId));
        $world->advance($command->ticks);
        $this->worlds->save($world);
    }
}
