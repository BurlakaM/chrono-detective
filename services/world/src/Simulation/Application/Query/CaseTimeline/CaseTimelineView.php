<?php

declare(strict_types=1);

namespace App\Simulation\Application\Query\CaseTimeline;

final readonly class CaseTimelineView
{
    /** @param list<TimelineEntry> $entries */
    public function __construct(
        public string $title,
        public array $entries,
    ) {
    }
}
