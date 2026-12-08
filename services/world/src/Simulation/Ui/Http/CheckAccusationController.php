<?php

declare(strict_types=1);

namespace App\Simulation\Ui\Http;

use App\Simulation\Application\Query\AccusationVerdict\AccusationVerdictQuery;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Symfony\Component\Routing\Attribute\Route;

/** Внутрішній endpoint для game. Назовні world не відкритий. */
final readonly class CheckAccusationController
{
    public function __construct(
        #[Autowire(service: 'query.bus')]
        private MessageBusInterface $queryBus,
    ) {
    }

    #[Route('/internal/cases/{caseId}/accusation', methods: ['POST'], requirements: ['caseId' => '[0-9a-f-]{36}'])]
    public function __invoke(string $caseId, #[MapRequestPayload] AccusationRequest $request): JsonResponse
    {
        $correct = $this->queryBus
            ->dispatch(new AccusationVerdictQuery($caseId, $request->personId))
            ->last(HandledStamp::class)
            ?->getResult();

        return new JsonResponse(['correct' => $correct === true]);
    }
}
