<?php

declare(strict_types=1);

namespace App\Investigation\Infrastructure;

use App\Investigation\Domain\CaseSubscription;
use App\Investigation\Domain\CaseUpdates;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;

#[AsAlias(CaseUpdates::class)]
final readonly class MercureCaseUpdates implements CaseUpdates
{
    private const string HUB_PATH = '/.well-known/mercure';

    public function __construct(
        private HubInterface $hub,
        private MercureTokens $tokens,
        private LoggerInterface $logger,
        #[Autowire(env: 'CELL_ID')]
        private string $cellId,
    ) {
    }

    public function opened(string $caseId): void
    {
        $this->publish($caseId, ['type' => 'case.opened']);
    }

    public function branchReady(string $caseId, string $branchId): void
    {
        $this->publish($caseId, ['type' => 'branch.ready', 'branchId' => $branchId]);
    }

    /** @param array<string, string> $message */
    private function publish(string $caseId, array $message): void
    {
        try {
            $this->hub->publish(new Update(self::topic($caseId), json_encode($message, \JSON_THROW_ON_ERROR), private: true));
        } catch (\Throwable $e) {
            // The hub must not block message handling: the client falls back to polling.
            $this->logger->warning('Mercure publish failed.', ['caseId' => $caseId, 'error' => $e->getMessage()]);
        }
    }

    public function subscriptionFor(string $caseId): CaseSubscription
    {
        // Each cell has its own hub and the subscriber token does not name it, so the path includes the cell.
        return new CaseSubscription('/cells/'.$this->cellId.self::HUB_PATH, self::topic($caseId), $this->tokens->subscriber([self::topic($caseId)]));
    }

    private static function topic(string $caseId): string
    {
        return '/cases/'.$caseId;
    }
}
