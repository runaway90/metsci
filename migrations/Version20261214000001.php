<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261214000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Widen jira_api_token and teams_webhook_url to TEXT for encrypted storage';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE projects ALTER COLUMN jira_api_token TYPE TEXT');
        $this->addSql('ALTER TABLE projects ALTER COLUMN teams_webhook_url TYPE TEXT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE projects ALTER COLUMN jira_api_token TYPE VARCHAR(512)');
        $this->addSql('ALTER TABLE projects ALTER COLUMN teams_webhook_url TYPE VARCHAR(512)');
    }
}
