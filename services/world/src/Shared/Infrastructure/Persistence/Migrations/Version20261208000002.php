<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261208000002 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the outbox and the inbox.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE outbox (
                id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                message_id UUID NOT NULL UNIQUE,
                type VARCHAR(100) NOT NULL,
                cell_id VARCHAR(50) NOT NULL,
                case_id UUID NOT NULL,
                payload JSONB NOT NULL,
                created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
                published_at TIMESTAMPTZ,
                attempts INT NOT NULL DEFAULT 0,
                last_error TEXT
            )
            SQL);
        $this->addSql('CREATE INDEX outbox_unpublished ON outbox (id) WHERE published_at IS NULL');
        $this->addSql(<<<'SQL'
            CREATE TABLE inbox (
                message_id UUID PRIMARY KEY,
                type VARCHAR(100) NOT NULL,
                case_id UUID NOT NULL,
                payload JSONB NOT NULL,
                processed_at TIMESTAMPTZ NOT NULL DEFAULT now()
            )
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE inbox');
        $this->addSql('DROP TABLE outbox');
    }
}
