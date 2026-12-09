<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261210000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Carry the trace id through the outbox.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE outbox ADD COLUMN trace_id CHAR(32)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE outbox DROP COLUMN trace_id');
    }
}
