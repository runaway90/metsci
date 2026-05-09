<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260510000003 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add Facebook global config for social media posts';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE facebook_config (
            id SERIAL NOT NULL,
            enabled BOOLEAN NOT NULL DEFAULT FALSE,
            page_id VARCHAR(64) DEFAULT NULL,
            page_access_token VARCHAR(512) DEFAULT NULL,
            post_on_checkpoint BOOLEAN NOT NULL DEFAULT TRUE,
            post_on_analysis BOOLEAN NOT NULL DEFAULT TRUE,
            PRIMARY KEY(id)
        )');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE facebook_config');
    }
}
