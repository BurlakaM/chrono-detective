<?php

declare(strict_types=1);

namespace App\Investigation\Application\Query;

use App\Investigation\Domain\CaseFile;

final readonly class InvestigationView
{
    public function __construct(
        public string $id,
        public string $status,
        public int $inspectionsLeft,
        public ?string $accusedId,
        public ?CaseFile $caseFile,
    ) {
    }
}
