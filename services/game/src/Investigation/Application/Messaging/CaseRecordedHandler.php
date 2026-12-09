<?php

declare(strict_types=1);

namespace App\Investigation\Application\Messaging;

use App\Investigation\Domain\CaseFiles;
use App\Investigation\Domain\CaseUpdates;
use App\Investigation\Domain\InvestigationRepository;
use App\Shared\Application\Messaging\Inbox;
use App\Shared\Application\Messaging\IntegrationMessage;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'event.bus')]
final readonly class CaseRecordedHandler
{
    public const string TYPE = 'world.case_recorded.v1';

    public function __construct(
        private Inbox $inbox,
        private CaseFiles $caseFiles,
        private InvestigationRepository $investigations,
        private CaseUpdates $updates,
    ) {
    }

    public function __invoke(IntegrationMessage $message): void
    {
        if (\in_array($message->type, ['world.witness_knowledge.v1', BranchRecordedHandler::TYPE], true)) {
            return; // це повідомлення для witness чи для гілок; черга світу спільна
        }
        if ($message->type !== self::TYPE) {
            throw new \UnexpectedValueException(\sprintf('Unexpected message type "%s".', $message->type));
        }
        if (!$this->inbox->remember($message)) {
            return;
        }

        $this->caseFiles->store($message->caseId, $message->payload);
        $this->investigations->markCaseFileArrived($message->caseId);
        $this->updates->opened($message->caseId);
    }
}
