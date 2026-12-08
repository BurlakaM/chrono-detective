<?php

declare(strict_types=1);

namespace App\Investigation\Ui\Http;

use App\Investigation\Application\Command\AccuseCommand;
use App\Investigation\Application\Query\InvestigationQuery;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class AccuseController extends InvestigationController
{
    #[Route('/api/v1/cases/{caseId}/accusation', methods: ['POST'], requirements: self::ID)]
    public function __invoke(string $caseId, #[CurrentUser] UserInterface $player, #[MapRequestPayload] AccusationRequest $request): JsonResponse
    {
        $this->commandBus->dispatch(new AccuseCommand($caseId, $player->getUserIdentifier(), $request->personId));

        return $this->answer(new InvestigationQuery($caseId, $player->getUserIdentifier()));
    }
}
