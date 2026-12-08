<?php

declare(strict_types=1);

namespace App\Investigation\Ui\Http;

use App\Investigation\Application\Query\InvestigationQuery;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class ShowCaseController extends InvestigationController
{
    #[Route('/api/v1/cases/{caseId}', methods: ['GET'], requirements: self::ID)]
    public function __invoke(string $caseId, #[CurrentUser] UserInterface $player): JsonResponse
    {
        return $this->answer(new InvestigationQuery($caseId, $player->getUserIdentifier()));
    }
}
