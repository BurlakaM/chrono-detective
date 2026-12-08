<?php

declare(strict_types=1);

namespace App\Investigation\Ui\Http;

use App\Investigation\Application\Command\InspectLocationCommand;
use App\Investigation\Application\Query\EvidenceQuery;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class InspectLocationController extends InvestigationController
{
    #[Route('/api/v1/cases/{caseId}/inspections', methods: ['POST'], requirements: self::ID)]
    public function __invoke(string $caseId, #[CurrentUser] UserInterface $player, #[MapRequestPayload] InspectionRequest $request): JsonResponse
    {
        $this->commandBus->dispatch(new InspectLocationCommand($caseId, $player->getUserIdentifier(), $request->locationId, $request->hour));

        return $this->answer(new EvidenceQuery($caseId, $player->getUserIdentifier()));
    }
}
