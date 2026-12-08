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
use App\Simulation\Domain\Event\PersonActed;
use App\Simulation\Domain\Event\PersonMoved;
use App\Simulation\Domain\Event\TimeAdvanced;
use App\Simulation\Domain\Exception\CaseNotFound;
use App\Simulation\Domain\Exception\ConcurrentCaseUpdate;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsAlias(CaseWorldRepository::class)]
final readonly class EventSourcedCaseWorldRepository implements CaseWorldRepository
{
    /** Явний список: у базі лежить тип події, а не ім'я класу. */
    private const array EVENTS = [
        CaseStarted::class,
        TimeAdvanced::class,
        PersonMoved::class,
        PersonActed::class,
        CrimeCommitted::class,
    ];

    public function __construct(
        private DbalEventStore $eventStore,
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
        $expectedVersion = $world->version();
        $events = array_map(
            static fn (DomainEvent $event): StoredEvent => new StoredEvent($event::eventType(), $event->toPayload()),
            $world->releaseEvents(),
        );

        try {
            $this->eventStore->append(
                $this->streamId($world->id()),
                $expectedVersion,
                $events,
                ['cellId' => $this->cellId, 'caseId' => $world->id()->toString()],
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
}
