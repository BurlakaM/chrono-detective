<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261208000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the event store.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE events (
                global_position BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                stream_id VARCHAR(100) NOT NULL,
                version INT NOT NULL CHECK (version > 0),
                event_type VARCHAR(100) NOT NULL,
                payload JSONB NOT NULL,
                metadata JSONB NOT NULL,
                occurred_at TIMESTAMPTZ NOT NULL DEFAULT now(),
                UNIQUE (stream_id, version)
            )
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE events');
    }
}
