<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260508000003 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add Microsoft Teams integration fields to projects';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE projects ADD teams_enabled BOOLEAN NOT NULL DEFAULT false');
        $this->addSql('ALTER TABLE projects ADD teams_webhook_url VARCHAR(512) DEFAULT NULL');
        $this->addSql('ALTER TABLE projects ADD teams_notify_on_checkpoint BOOLEAN NOT NULL DEFAULT true');
        $this->addSql('ALTER TABLE projects ADD teams_notify_on_analysis BOOLEAN NOT NULL DEFAULT true');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE projects DROP COLUMN teams_enabled');
        $this->addSql('ALTER TABLE projects DROP COLUMN teams_webhook_url');
        $this->addSql('ALTER TABLE projects DROP COLUMN teams_notify_on_checkpoint');
        $this->addSql('ALTER TABLE projects DROP COLUMN teams_notify_on_analysis');
    }
}
