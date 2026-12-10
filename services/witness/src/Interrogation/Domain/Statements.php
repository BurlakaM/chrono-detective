<?php

declare(strict_types=1);

namespace App\Interrogation\Domain;

interface Statements
{
    public function append(string $caseId, string $personId, Statement $statement): void;

    /** @return list<Statement> oldest first */
    public function recent(string $caseId, string $personId, int $limit): array;
}
