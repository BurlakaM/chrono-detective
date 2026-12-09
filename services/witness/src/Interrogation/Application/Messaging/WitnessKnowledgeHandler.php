<?php

declare(strict_types=1);

namespace App\Interrogation\Application\Messaging;

use App\Interrogation\Domain\Fact;
use App\Interrogation\Domain\WitnessFile;
use App\Interrogation\Domain\WitnessFiles;
use App\Shared\Application\Messaging\Inbox;
use App\Shared\Application\Messaging\IntegrationMessage;
use App\Shared\Domain\Payload;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'event.bus')]
final readonly class WitnessKnowledgeHandler
{
    public const string TYPE = 'world.witness_knowledge.v1';

    public function __construct(private Inbox $inbox, private WitnessFiles $files)
    {
    }

    public function __invoke(IntegrationMessage $message): void
    {
        if (\in_array($message->type, ['world.case_recorded.v1', 'world.branch_recorded.v1'], true)) {
            return; // ці повідомлення призначені для game; черга спільна
        }
        if ($message->type !== self::TYPE) {
            throw new \UnexpectedValueException(\sprintf('Unexpected message type "%s".', $message->type));
        }
        if (!$this->inbox->remember($message)) {
            return;
        }

        $knowledge = new Payload($message->payload);
        $places = [];
        foreach ($knowledge->objects('locations') as $location) {
            $places[$location->string('id')] = $location->string('name');
        }
        $people = [];
        $personas = [];
        foreach ($knowledge->objects('people') as $person) {
            $people[$person->string('id')] = $person->string('name');
            $personas[$person->string('id')] = $person->string('persona');
        }

        foreach ($knowledge->objects('witnesses') as $witness) {
            $personId = $witness->string('personId');
            $facts = [];
            foreach ($witness->objects('facts') as $fact) {
                $locationId = $fact->string('locationId');
                $place = $places[$locationId] ?? $locationId;
                $activity = $fact->optionalString('activity');
                $text = $fact->string('kind') === 'self'
                    ? ($activity === null
                        ? \sprintf('Ти був(ла) у місці «%s».', $place)
                        : \sprintf('Ти був(ла) у місці «%s» і там: %s.', $place, $activity))
                    : \sprintf('У місці «%s» ти бачив(ла): %s.', $place, $people[$fact->string('subjectId')] ?? $fact->string('subjectId'));
                $subject = $people[$fact->optionalString('subjectId') ?? ''] ?? $fact->optionalString('subjectId') ?? '';
                $summary = $fact->string('kind') === 'self'
                    ? ($activity ?? 'був(ла) тут')
                    : \sprintf('бачив(ла): %s', $subject);
                $facts[] = new Fact($fact->string('id'), $fact->string('time'), $locationId, $text, $summary);
            }
            $this->files->store($message->caseId, new WitnessFile($personId, $people[$personId] ?? $personId, $personas[$personId] ?? '', $facts));
        }
    }
}
