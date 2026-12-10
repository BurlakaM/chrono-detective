<?php

declare(strict_types=1);

namespace App\Simulation\Application\Messaging;

use App\Shared\Application\Messaging\Inbox;
use App\Shared\Application\Messaging\IntegrationMessage;
use App\Shared\Application\Messaging\Outbox;
use App\Shared\Domain\Payload;
use App\Simulation\Domain\CaseId;
use App\Simulation\Domain\CaseWorldRepository;
use App\Simulation\Domain\GameTime;
use App\Simulation\Domain\PublicRecord;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * The player meddled with the past: fork a branch, live it to the end of the day
 * and hand back the public record. The main timeline does not change.
 */
#[AsMessageHandler(bus: 'event.bus')]
final readonly class InterventionRequestedHandler
{
    public const string REQUESTED = 'game.intervention_requested.v1';
    private const string RECORDED = 'world.branch_recorded.v1';

    public function __construct(
        private Inbox $inbox,
        private Outbox $outbox,
        private CaseWorldRepository $worlds,
    ) {
    }

    public function __invoke(IntegrationMessage $message): void
    {
        if ($message->type !== self::REQUESTED) {
            return; // the game queue also carries other messages
        }
        if (!$this->inbox->remember($message)) {
            return;
        }

        $payload = new Payload($message->payload);
        $id = CaseId::fromString($message->caseId);
        $branchId = $payload->string('branchId');
        $at = GameTime::fromString($payload->string('time'));

        $world = $this->worlds->fork($id, $branchId, $at);
        $world->intervene($payload->string('personId'), $payload->string('locationId'));
        $world->advance(\PHP_INT_MAX);
        $this->worlds->saveBranch($id, $branchId, $world);

        $record = PublicRecord::fromHistory($this->worlds->branchHistory($id, $branchId));
        $this->outbox->add(self::RECORDED, $message->caseId, [
            'branchId' => $branchId,
            'intervention' => [
                'personId' => $payload->string('personId'),
                'locationId' => $payload->string('locationId'),
                'time' => $at->toString(),
            ],
            'observations' => $record['observations'],
        ]);
    }
}
