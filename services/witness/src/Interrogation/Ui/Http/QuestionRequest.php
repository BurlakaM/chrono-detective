<?php

declare(strict_types=1);

namespace App\Interrogation\Ui\Http;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class QuestionRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 500)]
        public string $question = '',
    ) {
    }
}
