<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

/** Tells the player about changes in a case, so the client does not have to poll. */
interface CaseUpdates
{
    /** Delivery is not guaranteed: the client must be able to learn the state without it. */
    public function opened(string $caseId): void;

    /** The branch has been played to the end of the day and can be inspected. */
    public function branchReady(string $caseId, string $branchId): void;

    /** A token for subscribing to changes of this case only. */
    public function subscriptionFor(string $caseId): CaseSubscription;
}
