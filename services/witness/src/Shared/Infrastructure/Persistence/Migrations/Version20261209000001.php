<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the inbox, witness files and statements.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE inbox (
                message_id UUID PRIMARY KEY,
                type VARCHAR(100) NOT NULL,
                case_id UUID NOT NULL,
                payload JSONB NOT NULL,
                processed_at TIMESTAMPTZ NOT NULL DEFAULT now()
            )
            SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE witness_files (
                case_id UUID NOT NULL,
                person_id VARCHAR(50) NOT NULL,
                data JSONB NOT NULL,
                PRIMARY KEY (case_id, person_id)
            )
            SQL);
        // Журнал лише дописується: збережену відповідь модель вдруге не генерує.
        $this->addSql(<<<'SQL'
            CREATE TABLE statements (
                id UUID PRIMARY KEY,
                case_id UUID NOT NULL,
                person_id VARCHAR(50) NOT NULL,
                question TEXT NOT NULL,
                reply TEXT NOT NULL,
                mood VARCHAR(20) NOT NULL,
                revealed_fact_ids JSONB NOT NULL,
                degraded BOOLEAN NOT NULL,
                model VARCHAR(100) NOT NULL,
                input_tokens INT NOT NULL,
                output_tokens INT NOT NULL,
                created_at TIMESTAMPTZ NOT NULL DEFAULT now()
            )
            SQL);
        $this->addSql('CREATE INDEX statements_by_witness ON statements (case_id, person_id, created_at)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE statements');
        $this->addSql('DROP TABLE witness_files');
        $this->addSql('DROP TABLE inbox');
    }
}
