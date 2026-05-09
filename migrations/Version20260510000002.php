<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260510000002 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add Telegram global config and per-project Telegram fields';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE telegram_config (
            id SERIAL NOT NULL,
            enabled BOOLEAN NOT NULL DEFAULT FALSE,
            bot_token VARCHAR(256) DEFAULT NULL,
            PRIMARY KEY(id)
        )');

        $this->addSql('ALTER TABLE projects ADD telegram_enabled BOOLEAN NOT NULL DEFAULT FALSE');
        $this->addSql('ALTER TABLE projects ADD telegram_chat_id VARCHAR(128) DEFAULT NULL');
        $this->addSql('ALTER TABLE projects ADD telegram_on_checkpoint BOOLEAN NOT NULL DEFAULT TRUE');
        $this->addSql('ALTER TABLE projects ADD telegram_on_analysis BOOLEAN NOT NULL DEFAULT TRUE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE telegram_config');
        $this->addSql('ALTER TABLE projects DROP telegram_enabled');
        $this->addSql('ALTER TABLE projects DROP telegram_chat_id');
        $this->addSql('ALTER TABLE projects DROP telegram_on_checkpoint');
        $this->addSql('ALTER TABLE projects DROP telegram_on_analysis');
    }
}
