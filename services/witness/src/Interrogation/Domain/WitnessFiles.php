<?php

declare(strict_types=1);

namespace App\Interrogation\Domain;

interface WitnessFiles
{
    public function store(string $caseId, WitnessFile $file): void;

    /** @throws WitnessNotFound */
    public function get(string $caseId, string $personId): WitnessFile;
}
