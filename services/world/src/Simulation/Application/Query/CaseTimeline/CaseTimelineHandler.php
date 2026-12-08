<?php

declare(strict_types=1);

namespace App\Simulation\Application\Query\CaseTimeline;

use App\Shared\Domain\DomainEvent;
use App\Simulation\Domain\CaseId;
use App\Simulation\Domain\CaseWorldRepository;
use App\Simulation\Domain\Event\CaseStarted;
use App\Simulation\Domain\Event\CrimeCommitted;
use App\Simulation\Domain\Event\PersonActed;
use App\Simulation\Domain\Event\PersonMoved;
use App\Simulation\Domain\Scenario\Scenario;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final readonly class CaseTimelineHandler
{
    public function __construct(private CaseWorldRepository $worlds)
    {
    }

    public function __invoke(CaseTimelineQuery $query): CaseTimelineView
    {
        $history = $this->worlds->history(CaseId::fromString($query->caseId));
        $started = $history[0] instanceof CaseStarted
            ? $history[0]
            : throw new \LogicException('A case stream must begin with CaseStarted.');

        $entries = [];
        foreach ($history as $event) {
            $entry = $this->describe($event, $started->scenario);
            if ($entry !== null) {
                $entries[] = $entry;
            }
        }

        return new CaseTimelineView($started->scenario->title, $entries);
    }

    private function describe(DomainEvent $event, Scenario $scenario): ?TimelineEntry
    {
        return match (true) {
            $event instanceof PersonMoved => new TimelineEntry($event->time->toString(), \sprintf(
                '%s: %s → %s',
                $scenario->personName($event->personId),
                $scenario->locationName($event->fromLocationId),
                $scenario->locationName($event->toLocationId),
            )),
            $event instanceof PersonActed => new TimelineEntry($event->time->toString(), \sprintf(
                '%s (%s): %s',
                $scenario->personName($event->personId),
                $scenario->locationName($event->locationId),
                $event->activity,
            )),
            $event instanceof CrimeCommitted => new TimelineEntry($event->time->toString(), \sprintf(
                'ЗЛОЧИН (%s): винуватець — %s, жертва — %s',
                $scenario->locationName($event->locationId),
                $scenario->personName($event->culpritId),
                $scenario->personName($event->victimId),
            )),
            default => null,
        };
    }
}
