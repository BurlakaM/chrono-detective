<?php

declare(strict_types=1);

namespace App\Investigation\Infrastructure;

use App\Investigation\Domain\Inspections;
use App\Shared\Domain\Payload;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(Inspections::class)]
final readonly class DbalInspections implements Inspections
{
    public function __construct(private Connection $connection)
    {
    }

    public function has(string $caseId, string $locationId, string $hour): bool
    {
        return $this->connection->fetchOne(
            'SELECT 1 FROM inspections WHERE case_id = :case AND location_id = :location AND hour = :hour',
            ['case' => $caseId, 'location' => $locationId, 'hour' => $hour],
        ) !== false;
    }

    public function add(string $caseId, string $locationId, string $hour): void
    {
        $this->connection->insert('inspections', ['case_id' => $caseId, 'location_id' => $locationId, 'hour' => $hour]);
    }

    public function of(string $caseId): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT location_id, hour FROM inspections WHERE case_id = :case ORDER BY hour, location_id',
            ['case' => $caseId],
        );

        return array_map(static function (array $row): array {
            $data = new Payload($row);

            return ['locationId' => $data->string('location_id'), 'hour' => $data->string('hour')];
        }, $rows);
    }
}
