<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Investigation\Infrastructure\MercureCaseUpdates;
use App\Investigation\Infrastructure\MercureTokens;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Mercure\HubInterface;

final class MercureCaseUpdatesTest extends TestCase
{
    public function test_subscription_points_to_the_hub_of_its_own_cell(): void
    {
        $tokens = new MercureTokens(str_repeat('s', 32), 'chrono-game', 'https://chrono.local/mercure');
        $updates = new MercureCaseUpdates(self::createStub(HubInterface::class), $tokens, new NullLogger(), 'cell-b');

        $subscription = $updates->subscriptionFor('42');

        self::assertSame('/cells/cell-b/.well-known/mercure', $subscription->hubUrl);
        self::assertSame('/cases/42', $subscription->topic);
    }
}
