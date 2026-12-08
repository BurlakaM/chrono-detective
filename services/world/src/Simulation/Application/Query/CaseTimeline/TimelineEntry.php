<?php

declare(strict_types=1);

namespace App\Simulation\Application\Query\CaseTimeline;

final readonly class TimelineEntry
{
    public function __construct(
        public string $time,
        public string $description,
    ) {
    }
}
