<?php

declare(strict_types=1);

namespace App\Simulation\Ui\Http;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class AccusationRequest
{
    public function __construct(
        #[Assert\NotBlank]
        public string $personId,
    ) {
    }
}
