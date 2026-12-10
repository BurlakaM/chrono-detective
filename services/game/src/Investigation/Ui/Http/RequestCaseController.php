<?php

declare(strict_types=1);

namespace App\Investigation\Ui\Http;

use App\Investigation\Application\Command\RequestCaseCommand;
use App\Investigation\Application\Query\InvestigationQuery;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Uid\Uuid;

final readonly class RequestCaseController extends InvestigationController
{
    #[Route('/api/v1/cases', methods: ['POST'])]
    public function __invoke(#[CurrentUser] UserInterface $player): JsonResponse
    {
        $caseId = Uuid::v7()->toRfc4122();
        // The player never sees the seed: with it the solution could be reproduced.
        $this->commandBus->dispatch(new RequestCaseCommand($caseId, $player->getUserIdentifier(), 'clockmaker', random_int(1, \PHP_INT_MAX)));

        return $this->answer(new InvestigationQuery($caseId, $player->getUserIdentifier()), Response::HTTP_ACCEPTED);
    }
}
