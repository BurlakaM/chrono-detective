<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

/**
 * Альтернативна гілка справи: що було б, якби гравець у момент $time відвів $personId до $locationId.
 * Докази гілки лежать у проєкції під її власним id, тому оглядати її можна так само, як і справу.
 */
final readonly class Branch
{
    public function __construct(
        public string $id,
        public string $caseId,
        public string $personId,
        public string $locationId,
        public string $time,
        public bool $ready,
    ) {
    }
}
