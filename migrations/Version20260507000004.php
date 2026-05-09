<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260507000004 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create smtp_config table for global SMTP settings';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE smtp_config (
            id          SERIAL PRIMARY KEY,
            enabled     BOOLEAN NOT NULL DEFAULT FALSE,
            host        VARCHAR(255),
            port        INTEGER DEFAULT 587,
            encryption  VARCHAR(10) NOT NULL DEFAULT 'tls',
            username    VARCHAR(255),
            password    VARCHAR(512),
            from_email  VARCHAR(255),
            from_name   VARCHAR(100)
        )");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE smtp_config');
    }
}
