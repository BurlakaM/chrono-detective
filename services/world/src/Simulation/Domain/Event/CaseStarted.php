<?php

declare(strict_types=1);

namespace App\Simulation\Domain\Event;

use App\Shared\Domain\DomainEvent;
use App\Shared\Domain\Payload;
use App\Simulation\Domain\CaseId;
use App\Simulation\Domain\Scenario\Scenario;

/**
 * Holds the whole scenario: the stream is self-contained, so editing the YAML does not change running cases.
 * culpritId is the solution, so this event must not leave world as it is.
 */
final readonly class CaseStarted implements DomainEvent
{
    public function __construct(
        public CaseId $caseId,
        public int $seed,
        public string $culpritId,
        public Scenario $scenario,
    ) {
    }

    public static function eventType(): string
    {
        return 'world.case_started.v1';
    }

    public function toPayload(): array
    {
        return [
            'caseId' => $this->caseId->toString(),
            'seed' => $this->seed,
            'culpritId' => $this->culpritId,
            'scenario' => $this->scenario->toPayload(),
        ];
    }

    public static function fromPayload(Payload $payload): self
    {
        return new self(
            CaseId::fromString($payload->string('caseId')),
            $payload->int('seed'),
            $payload->string('culpritId'),
            Scenario::fromPayload($payload->object('scenario')),
        );
    }
}
