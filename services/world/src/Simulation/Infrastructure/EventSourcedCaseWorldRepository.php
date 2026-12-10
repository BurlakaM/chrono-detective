<?php

declare(strict_types=1);

namespace App\Simulation\Infrastructure;

use App\Shared\Domain\DomainEvent;
use App\Shared\Domain\Payload;
use App\Shared\Infrastructure\EventStore\DbalEventStore;
use App\Shared\Infrastructure\EventStore\StoredEvent;
use App\Shared\Infrastructure\EventStore\StreamVersionConflict;
use App\Simulation\Domain\CaseId;
use App\Simulation\Domain\CaseWorld;
use App\Simulation\Domain\CaseWorldRepository;
use App\Simulation\Domain\Event\CaseStarted;
use App\Simulation\Domain\Event\CrimeCommitted;
use App\Simulation\Domain\Event\InterventionApplied;
use App\Simulation\Domain\Event\PersonActed;
use App\Simulation\Domain\Event\PersonMoved;
use App\Simulation\Domain\Event\TimeAdvanced;
use App\Simulation\Domain\Exception\CaseNotFound;
use App\Simulation\Domain\Exception\ConcurrentCaseUpdate;
use App\Simulation\Domain\Exception\InvalidIntervention;
use App\Simulation\Domain\GameTime;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsAlias(CaseWorldRepository::class)]
final readonly class EventSourcedCaseWorldRepository implements CaseWorldRepository
{
    /** Explicit list: the database stores the event type, not the class name. */
    private const array EVENTS = [
        CaseStarted::class,
        TimeAdvanced::class,
        PersonMoved::class,
        PersonActed::class,
        CrimeCommitted::class,
        InterventionApplied::class,
    ];

    public function __construct(
        private DbalEventStore $eventStore,
        private Connection $connection,
        #[Autowire(env: 'CELL_ID')]
        private string $cellId,
    ) {
    }

    public function get(CaseId $id): CaseWorld
    {
        return CaseWorld::reconstitute($this->history($id));
    }

    public function save(CaseWorld $world): void
    {
        $this->append($this->streamId($world->id()), $world, $world->id());
    }

    private function append(string $streamId, CaseWorld $world, CaseId $caseId): void
    {
        $expectedVersion = $world->version();
        $events = array_map(
            static fn (DomainEvent $event): StoredEvent => new StoredEvent($event::eventType(), $event->toPayload()),
            $world->releaseEvents(),
        );

        try {
            $this->eventStore->append(
                $streamId,
                $expectedVersion,
                $events,
                ['cellId' => $this->cellId, 'caseId' => $caseId->toString()],
            );
        } catch (StreamVersionConflict) {
            throw ConcurrentCaseUpdate::withId($world->id());
        }
    }

    public function history(CaseId $id): array
    {
        $events = array_map($this->deserialize(...), $this->eventStore->load($this->streamId($id)));

        return $events !== [] ? $events : throw CaseNotFound::withId($id);
    }

    public function fork(CaseId $id, string $branchId, GameTime $at): CaseWorld
    {
        $history = $this->history($id);
        $index = array_find_key(
            $history,
            static fn (DomainEvent $event): bool => $event instanceof TimeAdvanced && $event->time->equals($at),
        ) ?? throw InvalidIntervention::because(\sprintf('there is no moment %s in this case.', $at->toString()));

        try {
            $this->connection->insert('branches', ['branch_id' => $branchId, 'case_id' => $id->toString(), 'fork_version' => $index]);
        } catch (UniqueConstraintViolationException) {
            throw ConcurrentCaseUpdate::withId($id);
        }

        return CaseWorld::reconstitute(\array_slice($history, 0, $index));
    }

    public function saveBranch(CaseId $id, string $branchId, CaseWorld $world): void
    {
        $this->append($this->branchStreamId($id, $branchId), $world, $id);
    }

    public function branchHistory(CaseId $id, string $branchId): array
    {
        $fork = $this->connection->fetchOne(
            'SELECT fork_version FROM branches WHERE branch_id = :branch AND case_id = :case',
            ['branch' => $branchId, 'case' => $id->toString()],
        );
        if (!\is_int($fork)) {
            throw CaseNotFound::withId($id);
        }

        $own = array_map($this->deserialize(...), $this->eventStore->load($this->branchStreamId($id, $branchId)));

        $parent = $this->history($id);

        return [$parent[0], ...\array_slice($parent, 1, $fork - 1), ...$own];
    }

    private function deserialize(StoredEvent $stored): DomainEvent
    {
        $class = array_find(
            self::EVENTS,
            static fn (string $candidate): bool => $candidate::eventType() === $stored->type,
        ) ?? throw new \UnexpectedValueException(\sprintf('Unknown event type "%s".', $stored->type));

        return $class::fromPayload(new Payload($stored->payload));
    }

    private function streamId(CaseId $id): string
    {
        return 'case-'.$id->toString();
    }

    private function branchStreamId(CaseId $id, string $branchId): string
    {
        return 'case-'.$id->toString().'-branch-'.$branchId;
    }
}
