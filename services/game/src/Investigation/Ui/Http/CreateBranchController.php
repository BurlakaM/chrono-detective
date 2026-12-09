<?php

declare(strict_types=1);

namespace App\Investigation\Ui\Http;

use App\Investigation\Application\Command\CreateBranchCommand;
use App\Investigation\Application\Query\BranchesQuery;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Uid\Uuid;

final readonly class CreateBranchController extends InvestigationController
{
    #[Route('/api/v1/cases/{caseId}/branches', methods: ['POST'], requirements: self::ID)]
    public function __invoke(string $caseId, #[CurrentUser] UserInterface $player, #[MapRequestPayload] BranchRequest $request): JsonResponse
    {
        $this->commandBus->dispatch(new CreateBranchCommand(
            $caseId,
            $player->getUserIdentifier(),
            Uuid::v7()->toRfc4122(),
            $request->personId,
            $request->locationId,
            $request->time,
        ));

        return $this->answer(new BranchesQuery($caseId, $player->getUserIdentifier()), Response::HTTP_ACCEPTED);
    }
}
