<?php

declare(strict_types=1);

namespace App\Investigation\Ui\Http;

use App\Investigation\Application\Query\EvidenceQuery;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class ShowBranchEvidenceController extends InvestigationController
{
    #[Route('/api/v1/cases/{caseId}/branches/{branchId}/evidence', methods: ['GET'], requirements: self::ID + self::BRANCH)]
    public function __invoke(string $caseId, string $branchId, #[CurrentUser] UserInterface $player): JsonResponse
    {
        return $this->answer(new EvidenceQuery($caseId, $player->getUserIdentifier(), $branchId));
    }
}
