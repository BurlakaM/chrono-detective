<?php

declare(strict_types=1);

namespace App\Llm\Domain;

/** How much power is needed. Configuration picks the concrete model, not the domain. */
enum ModelTier: string
{
    case Fast = 'fast';
    case Smart = 'smart';
}
