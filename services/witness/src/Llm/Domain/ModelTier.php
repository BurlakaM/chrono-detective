<?php

declare(strict_types=1);

namespace App\Llm\Domain;

/** Яка потужність потрібна. Конкретну модель обирає конфігурація, а не домен. */
enum ModelTier: string
{
    case Fast = 'fast';
    case Smart = 'smart';
}
