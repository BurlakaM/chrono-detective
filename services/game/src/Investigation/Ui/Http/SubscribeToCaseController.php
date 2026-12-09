<?php

declare(strict_types=1);

namespace App\Investigation\Ui\Http;

use App\Investigation\Application\Query\SubscribeToCaseQuery;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class SubscribeToCaseController extends InvestigationController
{
    #[Route('/api/v1/cases/{caseId}/subscription', methods: ['POST'], requirements: self::ID)]
    public function __invoke(string $caseId, #[CurrentUser] UserInterface $player): JsonResponse
    {
        return $this->answer(new SubscribeToCaseQuery($caseId, $player->getUserIdentifier()));
    }
}
