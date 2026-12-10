<?php

declare(strict_types=1);

namespace App\Investigation\Application\Query;

use App\Investigation\Domain\CaseUpdates;
use App\Investigation\Domain\InvestigationRepository;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final readonly class SubscribeToCaseHandler
{
    public function __construct(
        private InvestigationRepository $investigations,
        private CaseUpdates $updates,
    ) {
    }

    /** @return array<string, string> */
    public function __invoke(SubscribeToCaseQuery $query): array
    {
        // A player may subscribe to their own case only.
        $this->investigations->get($query->caseId, $query->playerId);
        $subscription = $this->updates->subscriptionFor($query->caseId);

        return ['hubUrl' => $subscription->hubUrl, 'topic' => $subscription->topic, 'token' => $subscription->token];
    }
}
