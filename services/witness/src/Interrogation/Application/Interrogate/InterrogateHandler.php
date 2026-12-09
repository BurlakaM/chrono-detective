<?php

declare(strict_types=1);

namespace App\Interrogation\Application\Interrogate;

use App\Interrogation\Domain\Statements;
use App\Interrogation\Domain\WitnessFiles;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final readonly class InterrogateHandler
{
    private const int HISTORY_LIMIT = 6;

    public function __construct(
        private WitnessFiles $files,
        private Statements $statements,
        private WitnessVoice $voice,
    ) {
    }

    public function __invoke(InterrogateCommand $command): Testimony
    {
        $witness = $this->files->get($command->caseId, $command->personId);
        $history = $this->statements->recent($command->caseId, $command->personId, self::HISTORY_LIMIT);

        $statement = $this->voice->answer($witness, $history, $command->question);
        $this->statements->append($command->caseId, $command->personId, $statement);

        $revealed = [];
        foreach ($statement->revealedFactIds as $id) {
            $fact = $witness->fact($id);
            if ($fact !== null) {
                $revealed[] = ['id' => $fact->id, 'time' => $fact->time, 'locationId' => $fact->locationId, 'text' => $fact->text, 'summary' => $fact->summary];
            }
        }

        return new Testimony($witness->personId, $statement->reply, $statement->mood, $revealed, $statement->degraded);
    }
}
