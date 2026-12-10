<?php

declare(strict_types=1);

namespace App\Shared\Domain;

abstract class AggregateRoot
{
    private int $version = 0;

    /** @var list<DomainEvent> */
    private array $recordedEvents = [];

    final protected function __construct()
    {
    }

    /** @param list<DomainEvent> $history */
    public static function reconstitute(array $history): static
    {
        $aggregate = new static();
        foreach ($history as $event) {
            $aggregate->apply($event);
            ++$aggregate->version;
        }

        return $aggregate;
    }

    /** Number of events already stored. */
    public function version(): int
    {
        return $this->version;
    }

    /** @return list<DomainEvent> */
    public function releaseEvents(): array
    {
        $events = $this->recordedEvents;
        $this->recordedEvents = [];
        $this->version += \count($events);

        return $events;
    }

    protected function recordThat(DomainEvent $event): void
    {
        $this->apply($event);
        $this->recordedEvents[] = $event;
    }

    abstract protected function apply(DomainEvent $event): void;
}
