<?php

declare(strict_types=1);

namespace App\Investigation\Application\Messaging;

use App\Investigation\Domain\CaseFiles;
use App\Shared\Application\Messaging\Inbox;

/** Перебудовує проєкцію з отриманих повідомлень. */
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

        return $rebuilt;
    }
}
