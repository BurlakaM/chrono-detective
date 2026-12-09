<?php

declare(strict_types=1);

namespace App\Llm\Domain;

enum ChatRole: string
{
    case User = 'user';
    case Assistant = 'assistant';
}
