<?php

declare(strict_types=1);

namespace App\Simulation\Ui\Cli;

use App\Simulation\Application\Command\AdvanceTime\AdvanceTimeCommand;
use App\Simulation\Application\Command\StartCase\StartCaseCommand;
use App\Simulation\Application\Query\CaseTimeline\CaseTimelineQuery;
use App\Simulation\Application\Query\CaseTimeline\CaseTimelineView;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Symfony\Component\Uid\Uuid;

#[AsCommand(name: 'chrono:case:simulate', description: 'Run one case day and print the full truth (spoilers).')]
final readonly class SimulateCaseCommand
{
    public function __construct(
        #[Autowire(service: 'command.bus')]
        private MessageBusInterface $commandBus,
        #[Autowire(service: 'query.bus')]
        private MessageBusInterface $queryBus,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument]
        string $scenario = 'clockmaker',
        #[Option]
        ?int $seed = null,
    ): int {
        $seed ??= random_int(1, 1_000_000);
        $caseId = Uuid::v7()->toRfc4122();

        $this->commandBus->dispatch(new StartCaseCommand($caseId, $scenario, $seed));
        // The aggregate stops by itself at the end of the day.
        $this->commandBus->dispatch(new AdvanceTimeCommand($caseId, \PHP_INT_MAX));

        $view = $this->queryBus->dispatch(new CaseTimelineQuery($caseId))->last(HandledStamp::class)?->getResult();
        if (!$view instanceof CaseTimelineView) {
            throw new \LogicException('The timeline query returned no view.');
        }

        $io->title($view->title);
        foreach ($view->entries as $entry) {
            $io->writeln(\sprintf('%s  %s', $entry->time, $entry->description));
        }
        $io->success(\sprintf('Case %s, seed %d', $caseId, $seed));

        return Command::SUCCESS;
    }
}
