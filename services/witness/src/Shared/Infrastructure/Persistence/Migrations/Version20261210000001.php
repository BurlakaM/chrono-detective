<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261210000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Count language model calls and tokens for dashboards.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE llm_usage (
                tier VARCHAR(20) NOT NULL,
                model VARCHAR(100) NOT NULL,
                outcome VARCHAR(10) NOT NULL,
                calls BIGINT NOT NULL DEFAULT 0,
                input_tokens BIGINT NOT NULL DEFAULT 0,
                output_tokens BIGINT NOT NULL DEFAULT 0,
                duration_ms BIGINT NOT NULL DEFAULT 0,
                PRIMARY KEY (tier, model, outcome)
            )
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE llm_usage');
    }
}
