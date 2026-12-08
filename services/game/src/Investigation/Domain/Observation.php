<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

final readonly class Observation
{
    public function __construct(
        public string $time,
        public string $locationId,
        public string $personId,
        public ?string $activity,
    ) {
    }
}
