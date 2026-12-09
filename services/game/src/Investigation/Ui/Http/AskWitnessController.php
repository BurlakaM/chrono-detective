<?php

declare(strict_types=1);

namespace App\Investigation\Ui\Http;

use App\Investigation\Application\Query\AskWitnessQuery;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class AskWitnessController extends InvestigationController
{
    #[Route('/api/v1/cases/{caseId}/witnesses/{personId}/questions', methods: ['POST'], requirements: self::ID + ['personId' => '[a-z0-9_-]{1,50}'])]
    public function __invoke(string $caseId, string $personId, #[CurrentUser] UserInterface $player, #[MapRequestPayload] QuestionRequest $request): JsonResponse
    {
        return $this->answer(new AskWitnessQuery($caseId, $player->getUserIdentifier(), $personId, $request->question));
    }
}
