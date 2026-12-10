<?php

declare(strict_types=1);

namespace App\Investigation\Infrastructure;

use App\Investigation\Domain\CaseFile;
use App\Investigation\Domain\CaseFiles;
use App\Investigation\Domain\Observation;
use App\Shared\Domain\Payload;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(CaseFiles::class)]
final readonly class DbalCaseFiles implements CaseFiles
{
    public function __construct(private Connection $connection)
    {
    }

    public function store(string $caseId, array $record): void
    {
        $this->storeObservations($caseId, (new Payload($record))->objects('observations'));

        unset($record['observations']);
        // Read right away, so a broken message never reaches the projection.
        $this->toCaseFile($record);
        $this->connection->insert('case_files', [
            'case_id' => $caseId,
            'data' => json_encode($record, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE),
        ]);
    }

    public function storeObservations(string $subjectId, array $observations): void
    {
        foreach ($observations as $item) {
            $this->connection->insert('case_observations', [
                'case_id' => $subjectId,
                'time' => $item->string('time'),
                'location_id' => $item->string('locationId'),
                'person_id' => $item->string('personId'),
                'activity' => $item->optionalString('activity'),
            ]);
        }
    }

    public function find(string $caseId): ?CaseFile
    {
        $json = $this->connection->fetchOne('SELECT data FROM case_files WHERE case_id = :id', ['id' => $caseId]);
        if (!\is_string($json)) {
            return null;
        }
        $data = json_decode($json, true, flags: \JSON_THROW_ON_ERROR);

        return $this->toCaseFile(\is_array($data) ? $data : []);
    }

    public function observationsAt(string $caseId, string $locationId, string $hour): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT time, person_id, activity FROM case_observations
             WHERE case_id = :case AND location_id = :location AND left(time, 2) = :hour
             ORDER BY time, person_id',
            ['case' => $caseId, 'location' => $locationId, 'hour' => substr($hour, 0, 2)],
        );

        return array_map(static function (array $row) use ($locationId): Observation {
            $data = new Payload($row);

            return new Observation($data->string('time'), $locationId, $data->string('person_id'), $data->optionalString('activity'));
        }, $rows);
    }

    public function clear(): void
    {
        $this->connection->executeStatement('DELETE FROM case_observations');
        $this->connection->executeStatement('DELETE FROM case_files');
    }

    /** @param array<mixed> $data */
    private function toCaseFile(array $data): CaseFile
    {
        $payload = new Payload($data);
        $crime = $payload->object('crime');
        $named = static fn (Payload $item): array => ['id' => $item->string('id'), 'name' => $item->string('name')];

        return new CaseFile(
            $payload->string('title'),
            $payload->string('start'),
            $payload->string('end'),
            array_map($named, $payload->objects('locations')),
            array_map($named, $payload->objects('people')),
            $crime->string('victimId'),
            $crime->string('locationId'),
            $crime->string('time'),
            $crime->optionalString('trace'),
        );
    }
}
