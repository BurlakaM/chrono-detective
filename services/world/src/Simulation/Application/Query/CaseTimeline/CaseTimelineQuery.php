<?php

declare(strict_types=1);

namespace App\Simulation\Application\Query\CaseTimeline;

/** The whole truth about a case, solution included. For the developer only, not for the player. */
final readonly class CaseTimelineQuery
{
    public function __construct(public string $caseId)
    {
    }
}
