<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261208000002 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create players, investigations and case file projections.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE players (id UUID PRIMARY KEY, token_hash CHAR(64) NOT NULL UNIQUE)');
        $this->addSql(<<<'SQL'
            CREATE TABLE investigations (
                id UUID PRIMARY KEY,
                player_id UUID NOT NULL,
                status VARCHAR(20) NOT NULL,
                inspections_left INT NOT NULL CHECK (inspections_left >= 0),
                accused_id VARCHAR(50)
            )
            SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE inspections (
                case_id UUID NOT NULL,
                location_id VARCHAR(50) NOT NULL,
                hour CHAR(5) NOT NULL,
                PRIMARY KEY (case_id, location_id, hour)
            )
            SQL);
        // Projections: fully restored from the inbox.
        $this->addSql('CREATE TABLE case_files (case_id UUID PRIMARY KEY, data JSONB NOT NULL)');
        $this->addSql(<<<'SQL'
            CREATE TABLE case_observations (
                case_id UUID NOT NULL,
                time CHAR(5) NOT NULL,
                location_id VARCHAR(50) NOT NULL,
                person_id VARCHAR(50) NOT NULL,
                activity TEXT,
                PRIMARY KEY (case_id, time, person_id, location_id)
            )
            SQL);
    }

    public function down(Schema $schema): void
    {
        foreach (['case_observations', 'case_files', 'inspections', 'investigations', 'players'] as $table) {
            $this->addSql('DROP TABLE '.$table);
        }
    }
}
