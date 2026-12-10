<?php

declare(strict_types=1);

namespace App\Investigation\Application\Messaging;

use App\Investigation\Domain\Branches;
use App\Investigation\Domain\CaseFiles;
use App\Investigation\Domain\CaseUpdates;
use App\Shared\Application\Messaging\Inbox;
use App\Shared\Application\Messaging\IntegrationMessage;
use App\Shared\Domain\Payload;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/** World has played the branch to the end of the day: store its observations and let the player inspect them. */
#[AsMessageHandler(bus: 'event.bus')]
final readonly class BranchRecordedHandler
{
    public const string TYPE = 'world.branch_recorded.v1';

    public function __construct(
        private Inbox $inbox,
        private CaseFiles $caseFiles,
        private Branches $branches,
        private CaseUpdates $updates,
    ) {
    }

    public function __invoke(IntegrationMessage $message): void
    {
        if ($message->type !== self::TYPE) {
            return; // the world queue also carries other messages
        }
        if (!$this->inbox->remember($message)) {
            return;
        }

        $payload = new Payload($message->payload);
        $branchId = $payload->string('branchId');
        $this->caseFiles->storeObservations($branchId, $payload->objects('observations'));
        $this->branches->markReady($branchId);
        $this->updates->branchReady($message->caseId, $branchId);
    }
}
