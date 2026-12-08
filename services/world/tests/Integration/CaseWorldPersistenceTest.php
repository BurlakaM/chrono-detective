<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Simulation\Application\Command\AdvanceTime\AdvanceTimeCommand;
use App\Simulation\Application\Command\StartCase\StartCaseCommand;
use App\Simulation\Domain\CaseId;
use App\Simulation\Domain\CaseWorldRepository;
use App\Simulation\Domain\Exception\CaseNotFound;
use App\Simulation\Domain\Exception\ConcurrentCaseUpdate;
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

        // Запобіжник: TRUNCATE дозволений лише в тестовій базі.
        self::assertStringEndsWith('_test', (string) $this->connection->getDatabase());
        $this->connection->executeStatement('TRUNCATE events');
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
        // jsonb не зберігає порядок ключів.
        krsort($metadata);

        return $metadata;
    }
}
