<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

enum InvestigationStatus: string
{
    case Preparing = 'preparing';
    case Open = 'open';
    case Solved = 'solved';
    case Failed = 'failed';
}
