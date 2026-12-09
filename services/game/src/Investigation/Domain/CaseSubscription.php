<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

final readonly class CaseSubscription
{
    public function __construct(
        public string $hubUrl,
        public string $topic,
        public string $token,
    ) {
    }
}
