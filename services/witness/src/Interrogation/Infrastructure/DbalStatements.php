<?php

declare(strict_types=1);

namespace App\Interrogation\Infrastructure;

use App\Interrogation\Domain\Mood;
use App\Interrogation\Domain\Statement;
use App\Interrogation\Domain\Statements;
use App\Shared\Domain\Payload;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Uid\Uuid;

#[AsAlias(Statements::class)]
final readonly class DbalStatements implements Statements
{
    public function __construct(private Connection $connection)
    {
    }

    public function append(string $caseId, string $personId, Statement $statement): void
    {
        $this->connection->executeStatement(
            'INSERT INTO statements (id, case_id, person_id, question, reply, mood, revealed_fact_ids, degraded, model, input_tokens, output_tokens)
             VALUES (:id, :case, :person, :question, :reply, :mood, :facts, :degraded, :model, :in, :out)',
            [
                'id' => Uuid::v7()->toRfc4122(),
                'case' => $caseId,
                'person' => $personId,
                'question' => $statement->question,
                'reply' => $statement->reply,
                'mood' => $statement->mood->value,
                'facts' => json_encode($statement->revealedFactIds, \JSON_THROW_ON_ERROR),
                'degraded' => $statement->degraded,
                'model' => $statement->model,
                'in' => $statement->inputTokens,
                'out' => $statement->outputTokens,
            ],
            ['degraded' => \Doctrine\DBAL\ParameterType::BOOLEAN],
        );
    }

    public function recent(string $caseId, string $personId, int $limit): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT * FROM (SELECT * FROM statements WHERE case_id = :case AND person_id = :person ORDER BY id DESC LIMIT :limit) latest ORDER BY id',
            ['case' => $caseId, 'person' => $personId, 'limit' => $limit],
            ['limit' => \Doctrine\DBAL\ParameterType::INTEGER],
        );

        return array_map(static function (array $row): Statement {
            $payload = new Payload($row);
            $facts = json_decode($payload->string('revealed_fact_ids'), true, 8, \JSON_THROW_ON_ERROR);

            return new Statement(
                $payload->string('question'),
                $payload->string('reply'),
                Mood::from($payload->string('mood')),
                \is_array($facts) ? array_values(array_filter($facts, \is_string(...))) : [],
                (bool) $row['degraded'],
                $payload->string('model'),
                $payload->int('input_tokens'),
                $payload->int('output_tokens'),
            );
        }, $rows);
    }
}
