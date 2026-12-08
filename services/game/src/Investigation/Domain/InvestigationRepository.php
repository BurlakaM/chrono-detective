<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

interface InvestigationRepository
{
    public function add(Investigation $investigation): void;

    public function save(Investigation $investigation): void;

    /**
     * Чужа справа для гравця не існує.
     *
     * @throws InvestigationNotFound
     */
    public function get(string $id, string $playerId): Investigation;

    /**
     * Те саме, але з блокуванням рядка до кінця транзакції.
     *
     * @throws InvestigationNotFound
     */
    public function getForUpdate(string $id, string $playerId): Investigation;

    public function markCaseFileArrived(string $id): void;
}
