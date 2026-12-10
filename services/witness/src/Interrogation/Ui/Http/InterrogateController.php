<?php

declare(strict_types=1);

namespace App\Interrogation\Ui\Http;

use App\Interrogation\Application\Interrogate\InterrogateCommand;
use App\Interrogation\Application\Interrogate\Testimony;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Symfony\Component\Routing\Attribute\Route;

/** Internal call from game. Not reachable from outside (through Traefik). */
final readonly class InterrogateController
{
    public function __construct(
        #[Autowire(service: 'command.bus')]
        private MessageBusInterface $commandBus,
    ) {
    }

    #[Route(
        '/internal/cases/{caseId}/witnesses/{personId}/questions',
        methods: ['POST'],
        requirements: ['caseId' => '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}', 'personId' => '[a-z0-9_-]{1,50}'],
    )]
    public function __invoke(string $caseId, string $personId, #[MapRequestPayload] QuestionRequest $request): JsonResponse
    {
        $testimony = $this->commandBus->dispatch(new InterrogateCommand($caseId, $personId, $request->question))
            ->last(HandledStamp::class)?->getResult();

        return new JsonResponse($testimony instanceof Testimony ? $testimony->toArray() : throw new \LogicException('No testimony.'));
    }
}
