<?php

declare(strict_types=1);

namespace App\Investigation\Ui\Http;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class BranchRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 50)]
        public string $personId,
        #[Assert\NotBlank]
        #[Assert\Length(max: 50)]
        public string $locationId,
        #[Assert\NotBlank]
        #[Assert\Length(max: 5)]
        public string $time,
    ) {
    }
}
