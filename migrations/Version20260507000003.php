<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260507000003 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add email notification and Jira integration settings to projects';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE projects ADD notify_enabled BOOLEAN NOT NULL DEFAULT FALSE');
        $this->addSql('ALTER TABLE projects ADD notify_emails JSON DEFAULT NULL');
        $this->addSql('ALTER TABLE projects ADD notify_on_checkpoint BOOLEAN NOT NULL DEFAULT TRUE');
        $this->addSql('ALTER TABLE projects ADD notify_on_analysis BOOLEAN NOT NULL DEFAULT TRUE');
        $this->addSql('ALTER TABLE projects ADD jira_enabled BOOLEAN NOT NULL DEFAULT FALSE');
        $this->addSql('ALTER TABLE projects ADD jira_url VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE projects ADD jira_project_key VARCHAR(50) DEFAULT NULL');
        $this->addSql('ALTER TABLE projects ADD jira_user_email VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE projects ADD jira_api_token VARCHAR(512) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE projects DROP notify_enabled');
        $this->addSql('ALTER TABLE projects DROP notify_emails');
        $this->addSql('ALTER TABLE projects DROP notify_on_checkpoint');
        $this->addSql('ALTER TABLE projects DROP notify_on_analysis');
        $this->addSql('ALTER TABLE projects DROP jira_enabled');
        $this->addSql('ALTER TABLE projects DROP jira_url');
        $this->addSql('ALTER TABLE projects DROP jira_project_key');
        $this->addSql('ALTER TABLE projects DROP jira_user_email');
        $this->addSql('ALTER TABLE projects DROP jira_api_token');
    }
}
