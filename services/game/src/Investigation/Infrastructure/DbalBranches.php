<?php

declare(strict_types=1);

namespace App\Investigation\Infrastructure;

use App\Investigation\Domain\Branch;
use App\Investigation\Domain\Branches;
use App\Shared\Domain\Payload;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(Branches::class)]
final readonly class DbalBranches implements Branches
{
    private const string COLUMNS = 'id, case_id, person_id, location_id, at, status';

    public function __construct(private Connection $connection)
    {
    }

    public function add(Branch $branch): void
    {
        $this->connection->insert('branches', [
            'id' => $branch->id,
            'case_id' => $branch->caseId,
            'person_id' => $branch->personId,
            'location_id' => $branch->locationId,
            'at' => $branch->time,
            'status' => $branch->ready ? 'ready' : 'pending',
        ]);
    }

    public function markReady(string $branchId): void
    {
        $this->connection->update('branches', ['status' => 'ready'], ['id' => $branchId]);
    }

    public function find(string $caseId, string $branchId): ?Branch
    {
        $row = $this->connection->fetchAssociative(
            'SELECT '.self::COLUMNS.' FROM branches WHERE id = :id AND case_id = :case',
            ['id' => $branchId, 'case' => $caseId],
        );

        return $row === false ? null : $this->toBranch($row);
    }

    public function of(string $caseId): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT '.self::COLUMNS.' FROM branches WHERE case_id = :case ORDER BY created_at, id',
            ['case' => $caseId],
        );

        return array_map($this->toBranch(...), $rows);
    }

    /** @param array<string, mixed> $row */
    private function toBranch(array $row): Branch
    {
        $data = new Payload($row);

        return new Branch(
            $data->string('id'),
            $data->string('case_id'),
            $data->string('person_id'),
            $data->string('location_id'),
            $data->string('at'),
            $data->string('status') === 'ready',
        );
    }
}
