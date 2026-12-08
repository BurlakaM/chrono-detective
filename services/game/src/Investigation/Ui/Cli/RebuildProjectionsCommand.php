<?php

declare(strict_types=1);

namespace App\Investigation\Ui\Cli;

use App\Investigation\Application\Messaging\RebuildCaseFiles;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'chrono:projections:rebuild', description: 'Rebuild case files from received messages.')]
final readonly class RebuildProjectionsCommand
{
    public function __construct(private RebuildCaseFiles $rebuild)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $io->success(\sprintf('Rebuilt %d case files.', ($this->rebuild)()));

        return Command::SUCCESS;
    }
}
