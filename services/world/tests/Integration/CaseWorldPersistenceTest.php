<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Simulation\Application\Command\AdvanceTime\AdvanceTimeCommand;
use App\Simulation\Application\Command\StartCase\StartCaseCommand;
use App\Simulation\Domain\CaseId;
use App\Simulation\Domain\CaseWorldRepository;
use App\Simulation\Domain\Event\InterventionApplied;
use App\Simulation\Domain\Event\TimeAdvanced;
use App\Simulation\Domain\Exception\CaseNotFound;
use App\Simulation\Domain\Exception\ConcurrentCaseUpdate;
use App\Simulation\Domain\Exception\InvalidIntervention;
use App\Simulation\Domain\GameTime;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\MessageBusInterface;

final class CaseWorldPersistenceTest extends KernelTestCase
{
    private const string ID = '0199a000-0000-7000-8000-000000000002';

    private CaseWorldRepository $worlds;
    private Connection $connection;
    private MessageBusInterface $commandBus;

    protected function setUp(): void
    {
        $container = self::getContainer();
        $worlds = $container->get(CaseWorldRepository::class);
        $connection = $container->get(Connection::class);
        $commandBus = $container->get('command.bus');
        self::assertInstanceOf(CaseWorldRepository::class, $worlds);
        self::assertInstanceOf(Connection::class, $connection);
        self::assertInstanceOf(MessageBusInterface::class, $commandBus);
        [$this->worlds, $this->connection, $this->commandBus] = [$worlds, $connection, $commandBus];

        // Safety net: TRUNCATE is allowed in the test database only.
        self::assertStringEndsWith('_test', (string) $this->connection->getDatabase());
        $this->connection->executeStatement('TRUNCATE events, branches');
    }

    public function test_a_branch_reads_parent_events_and_leaves_the_main_stream_untouched(): void
    {
        $this->commandBus->dispatch(new StartCaseCommand(self::ID, 'clockmaker', 3));
        $this->commandBus->dispatch(new AdvanceTimeCommand(self::ID, \PHP_INT_MAX));
        $id = CaseId::fromString(self::ID);
        $mainBefore = $this->worlds->history($id);
        $branchId = '0199a000-0000-7000-8000-0000000000b1';

        $world = $this->worlds->fork($id, $branchId, GameTime::fromString('21:15'));
        $world->intervene('olena', 'library');
        $world->advance(\PHP_INT_MAX);
        $this->worlds->saveBranch($id, $branchId, $world);

        self::assertEquals($mainBefore, $this->worlds->history($id));
        $branch = $this->worlds->branchHistory($id, $branchId);
        $fork = array_find_key($mainBefore, static fn ($e): bool => $e instanceof TimeAdvanced && $e->time->toString() === '21:15');
        self::assertNotNull($fork);
        self::assertEquals(\array_slice($mainBefore, 0, $fork), \array_slice($branch, 0, $fork));
        self::assertInstanceOf(InterventionApplied::class, $branch[$fork]);
        self::assertSame($world->version(), \count($branch));
    }

    public function test_cannot_fork_at_a_moment_that_does_not_exist(): void
    {
        $this->commandBus->dispatch(new StartCaseCommand(self::ID, 'clockmaker', 3));
        $this->commandBus->dispatch(new AdvanceTimeCommand(self::ID, 4));

        $this->expectException(InvalidIntervention::class);
        $this->worlds->fork(CaseId::fromString(self::ID), '0199a000-0000-7000-8000-0000000000b2', GameTime::fromString('21:15'));
    }

    public function test_commands_persist_a_case_that_can_be_loaded_again(): void
    {
        $this->commandBus->dispatch(new StartCaseCommand(self::ID, 'clockmaker', 42));
        $this->commandBus->dispatch(new AdvanceTimeCommand(self::ID, 4));

        $world = $this->worlds->get(CaseId::fromString(self::ID));

        self::assertSame('09:00', $world->now()->toString());
        self::assertSame($world->version(), $this->countEvents());
        self::assertSame(
            ['cellId' => 'cell-a', 'caseId' => self::ID],
            $this->firstMetadata(),
        );
    }

    public function test_second_writer_gets_a_conflict_and_writes_nothing(): void
    {
        $this->commandBus->dispatch(new StartCaseCommand(self::ID, 'clockmaker', 42));
        $first = $this->worlds->get(CaseId::fromString(self::ID));
        $second = $this->worlds->get(CaseId::fromString(self::ID));

        $first->advance(1);
        $this->worlds->save($first);
        $stored = $this->countEvents();
        $second->advance(3);

        try {
            $this->worlds->save($second);
            self::fail('A conflict was expected.');
        } catch (ConcurrentCaseUpdate) {
            self::assertSame($stored, $this->countEvents());
        }
    }

    public function test_unknown_case_is_reported(): void
    {
        $this->expectException(CaseNotFound::class);

        $this->worlds->get(CaseId::fromString(self::ID));
    }

    private function countEvents(): int
    {
        $count = $this->connection->fetchOne('SELECT count(*) FROM events');
        self::assertIsInt($count);

        return $count;
    }

    /** @return array<mixed> */
    private function firstMetadata(): array
    {
        $json = $this->connection->fetchOne('SELECT metadata FROM events ORDER BY global_position LIMIT 1');
        self::assertIsString($json);
        $metadata = json_decode($json, true);
        self::assertIsArray($metadata);
        // jsonb does not preserve key order.
        krsort($metadata);

        return $metadata;
    }
}
