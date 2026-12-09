<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Record where each time branch forks from the main history.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE branches (
                branch_id UUID PRIMARY KEY,
                case_id UUID NOT NULL,
                fork_version INT NOT NULL CHECK (fork_version > 0),
                created_at TIMESTAMPTZ NOT NULL DEFAULT now()
            )
            SQL);
        $this->addSql('CREATE INDEX branches_case_id ON branches (case_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE branches');
    }
}
