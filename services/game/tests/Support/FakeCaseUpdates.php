<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Investigation\Domain\CaseSubscription;
use App\Investigation\Domain\CaseUpdates;

final class FakeCaseUpdates implements CaseUpdates
{
    /** @var list<string> */
    public static array $opened = [];

    public function opened(string $caseId): void
    {
        self::$opened[] = $caseId;
    }

    /** @var list<string> */
    public static array $branchesReady = [];

    public function branchReady(string $caseId, string $branchId): void
    {
        self::$branchesReady[] = $branchId;
    }

    public function subscriptionFor(string $caseId): CaseSubscription
    {
        return new CaseSubscription('/.well-known/mercure', '/cases/'.$caseId, 'test-token');
    }
}
