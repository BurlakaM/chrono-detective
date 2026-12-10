<?php

declare(strict_types=1);

namespace App\Simulation\Application\Messaging;

use App\Shared\Application\Messaging\Inbox;
use App\Shared\Application\Messaging\IntegrationMessage;
use App\Shared\Application\Messaging\Outbox;
use App\Shared\Domain\Payload;
use App\Simulation\Domain\CaseId;
use App\Simulation\Domain\CaseWorld;
use App\Simulation\Domain\CaseWorldRepository;
use App\Simulation\Domain\PublicRecord;
use App\Simulation\Domain\Scenario\ScenarioCatalog;
use App\Simulation\Domain\WitnessKnowledge;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/** The game ordered a case: live through the day and hand back the public record. */
#[AsMessageHandler(bus: 'event.bus')]
final readonly class CaseRequestedHandler
{
    private const string REQUESTED = 'game.case_requested.v1';
    private const string RECORDED = 'world.case_recorded.v1';
    private const string KNOWLEDGE = 'world.witness_knowledge.v1';

    public function __construct(
        private Inbox $inbox,
        private Outbox $outbox,
        private ScenarioCatalog $scenarios,
        private CaseWorldRepository $worlds,
    ) {
    }

    public function __invoke(IntegrationMessage $message): void
    {
        if ($message->type === InterventionRequestedHandler::REQUESTED) {
            return; // meant for branches; the game queue is shared
        }
        if ($message->type !== self::REQUESTED) {
            throw new \UnexpectedValueException(\sprintf('Unexpected message type "%s".', $message->type));
        }
        if (!$this->inbox->remember($message)) {
            return;
        }

        $payload = new Payload($message->payload);
        $id = CaseId::fromString($message->caseId);
        $world = CaseWorld::start($id, $this->scenarios->get($payload->string('scenarioId')), $payload->int('seed'));
        $world->advance(\PHP_INT_MAX);
        $this->worlds->save($world);

        $history = $this->worlds->history($id);
        $this->outbox->add(self::RECORDED, $message->caseId, PublicRecord::fromHistory($history));
        $this->outbox->add(self::KNOWLEDGE, $message->caseId, WitnessKnowledge::fromHistory($history));
    }
}
