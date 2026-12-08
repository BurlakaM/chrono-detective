<?php

declare(strict_types=1);

namespace App\Simulation\Application\Query\CaseTimeline;

/** Повна правда про справу, разом із розгадкою. Лише для розробника, не для гравця. */
final readonly class CaseTimelineQuery
{
    public function __construct(public string $caseId)
    {
    }
}
