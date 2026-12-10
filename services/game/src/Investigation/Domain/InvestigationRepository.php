<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

interface InvestigationRepository
{
    public function add(Investigation $investigation): void;

    public function save(Investigation $investigation): void;

    /**
     * Someone else's case does not exist for a player.
     *
     * @throws InvestigationNotFound
     */
    public function get(string $id, string $playerId): Investigation;

    /**
     * The same, but the row stays locked until the transaction ends.
     *
     * @throws InvestigationNotFound
     */
    public function getForUpdate(string $id, string $playerId): Investigation;

    public function markCaseFileArrived(string $id): void;
}
