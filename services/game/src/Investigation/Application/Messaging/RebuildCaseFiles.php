<?php

declare(strict_types=1);

namespace App\Investigation\Application\Messaging;

use App\Investigation\Domain\CaseFiles;
use App\Shared\Application\Messaging\Inbox;
use App\Shared\Domain\Payload;

/** Rebuilds the projection from the received messages. */
final readonly class RebuildCaseFiles
{
    public function __construct(
        private Inbox $inbox,
        private CaseFiles $caseFiles,
    ) {
    }

    public function __invoke(): int
    {
        $this->caseFiles->clear();

        $rebuilt = 0;
        foreach ($this->inbox->received(CaseRecordedHandler::TYPE) as $caseId => $record) {
            $this->caseFiles->store($caseId, $record);
            ++$rebuilt;
        }
        foreach ($this->inbox->received(BranchRecordedHandler::TYPE) as $record) {
            $payload = new Payload($record);
            $this->caseFiles->storeObservations($payload->string('branchId'), $payload->objects('observations'));
        }

        return $rebuilt;
    }
}
