<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

/** Допит свідка: його знає сервіс witness, а не game. */
interface WitnessInterrogator
{
    /** @throws UnknownSubject */
    public function ask(string $caseId, string $personId, string $question): WitnessAnswer;
}
