<?php

declare(strict_types=1);

namespace App\Interrogation\Infrastructure;

use App\Interrogation\Domain\WitnessFile;
use App\Interrogation\Domain\WitnessFiles;
use App\Interrogation\Domain\WitnessNotFound;
use App\Shared\Domain\Payload;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(WitnessFiles::class)]
final readonly class DbalWitnessFiles implements WitnessFiles
{
    public function __construct(private Connection $connection)
    {
    }

    public function store(string $caseId, WitnessFile $file): void
    {
        $this->connection->executeStatement(
            'INSERT INTO witness_files (case_id, person_id, data) VALUES (:case, :person, :data)
             ON CONFLICT (case_id, person_id) DO UPDATE SET data = EXCLUDED.data',
            ['case' => $caseId, 'person' => $file->personId, 'data' => json_encode($file->toPayload(), \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE)],
        );
    }

    public function get(string $caseId, string $personId): WitnessFile
    {
        $json = $this->connection->fetchOne('SELECT data FROM witness_files WHERE case_id = :case AND person_id = :person', ['case' => $caseId, 'person' => $personId]);
        if (!\is_string($json)) {
            throw WitnessNotFound::with($caseId, $personId);
        }
        $data = json_decode($json, true, 16, \JSON_THROW_ON_ERROR);

        return WitnessFile::fromPayload(new Payload(\is_array($data) ? $data : []));
    }
}
