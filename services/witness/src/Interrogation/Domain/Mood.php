<?php

declare(strict_types=1);

namespace App\Interrogation\Domain;

enum Mood: string
{
    case Neutral = 'neutral';
    case Calm = 'calm';
    case Nervous = 'nervous';
    case Annoyed = 'annoyed';
    case Sad = 'sad';
    case Evasive = 'evasive';
}
