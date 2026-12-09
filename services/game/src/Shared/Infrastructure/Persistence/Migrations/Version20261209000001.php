<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create time branches of a case.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE branches (
                id UUID PRIMARY KEY,
                case_id UUID NOT NULL,
                person_id VARCHAR(50) NOT NULL,
                location_id VARCHAR(50) NOT NULL,
                at CHAR(5) NOT NULL,
                status VARCHAR(10) NOT NULL,
                created_at TIMESTAMPTZ NOT NULL DEFAULT now()
            )
            SQL);
        $this->addSql('CREATE INDEX branches_case_id ON branches (case_id, created_at)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE branches');
    }
}
