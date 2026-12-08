<?php

declare(strict_types=1);

namespace App\Investigation\Infrastructure;

use App\Investigation\Domain\Investigation;
use App\Investigation\Domain\InvestigationNotFound;
use App\Investigation\Domain\InvestigationRepository;
use App\Investigation\Domain\InvestigationStatus;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(InvestigationRepository::class)]
final readonly class DbalInvestigationRepository implements InvestigationRepository
{
    public function __construct(private Connection $connection)
    {
    }

    public function add(Investigation $investigation): void
    {
        $this->connection->insert('investigations', [
            'id' => $investigation->id,
            'player_id' => $investigation->playerId,
            'status' => $investigation->status()->value,
            'inspections_left' => $investigation->inspectionsLeft(),
        ]);
    }

    public function save(Investigation $investigation): void
    {
        $this->connection->update('investigations', [
            'status' => $investigation->status()->value,
            'inspections_left' => $investigation->inspectionsLeft(),
            'accused_id' => $investigation->accusedId(),
        ], ['id' => $investigation->id]);
    }

    public function get(string $id, string $playerId): Investigation
    {
        return $this->fetch($id, $playerId, '');
    }

    public function getForUpdate(string $id, string $playerId): Investigation
    {
        return $this->fetch($id, $playerId, ' FOR UPDATE');
    }

    public function markCaseFileArrived(string $id): void
    {
        $playerId = $this->connection->fetchOne('SELECT player_id FROM investigations WHERE id = :id', ['id' => $id]);
        if (!\is_string($playerId)) {
            throw InvestigationNotFound::withId($id);
        }

        $investigation = $this->getForUpdate($id, $playerId);
        $investigation->caseFileArrived();
        $this->save($investigation);
    }

    private function fetch(string $id, string $playerId, string $lock): Investigation
    {
        $row = $this->connection->fetchAssociative(
            'SELECT status, inspections_left, accused_id FROM investigations WHERE id = :id AND player_id = :player'.$lock,
            ['id' => $id, 'player' => $playerId],
        );
        if ($row === false) {
            throw InvestigationNotFound::withId($id);
        }

        ['status' => $status, 'inspections_left' => $left, 'accused_id' => $accused] = $row;
        if (!\is_string($status) || !\is_int($left) || ($accused !== null && !\is_string($accused))) {
            throw new \UnexpectedValueException('Corrupted investigation row.');
        }

        return Investigation::restore($id, $playerId, InvestigationStatus::from($status), $left, $accused);
    }
}
