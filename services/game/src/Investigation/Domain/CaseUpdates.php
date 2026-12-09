<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

/** Сповіщення гравця про зміни у справі, щоб клієнту не доводилося опитувати сервер. */
interface CaseUpdates
{
    /** Сповіщення не гарантоване: клієнт має вміти дізнатися стан і без нього. */
    public function opened(string $caseId): void;

    /** Гілку прожито до кінця доби: її можна оглядати. */
    public function branchReady(string $caseId, string $branchId): void;

    /** Токен підписки на зміни саме цієї справи. */
    public function subscriptionFor(string $caseId): CaseSubscription;
}
