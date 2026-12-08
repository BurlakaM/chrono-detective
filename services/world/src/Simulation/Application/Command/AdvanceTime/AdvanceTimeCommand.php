<?php

declare(strict_types=1);

namespace App\Simulation\Application\Command\AdvanceTime;

final readonly class AdvanceTimeCommand
{
    public function __construct(
        public string $caseId,
        public int $ticks,
    ) {
    }
}
