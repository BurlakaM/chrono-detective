<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

/** Questioning a witness: the witness service knows them, not game. */
interface WitnessInterrogator
{
    /** @throws UnknownSubject */
    public function ask(string $caseId, string $personId, string $question): WitnessAnswer;
}
