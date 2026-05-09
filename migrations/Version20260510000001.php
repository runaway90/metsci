<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260510000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add SMS config table and SMS notification fields to projects';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE sms_config (
            id SERIAL NOT NULL,
            enabled BOOLEAN NOT NULL DEFAULT false,
            twilio_sid VARCHAR(64) DEFAULT NULL,
            twilio_token VARCHAR(256) DEFAULT NULL,
            from_number VARCHAR(32) DEFAULT NULL,
            PRIMARY KEY(id)
        )');

        $this->addSql('ALTER TABLE projects ADD sms_enabled BOOLEAN NOT NULL DEFAULT false');
        $this->addSql('ALTER TABLE projects ADD sms_phones JSON DEFAULT NULL');
        $this->addSql('ALTER TABLE projects ADD sms_on_checkpoint BOOLEAN NOT NULL DEFAULT true');
        $this->addSql('ALTER TABLE projects ADD sms_on_analysis BOOLEAN NOT NULL DEFAULT true');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE sms_config');
        $this->addSql('ALTER TABLE projects DROP COLUMN sms_enabled');
        $this->addSql('ALTER TABLE projects DROP COLUMN sms_phones');
        $this->addSql('ALTER TABLE projects DROP COLUMN sms_on_checkpoint');
        $this->addSql('ALTER TABLE projects DROP COLUMN sms_on_analysis');
    }
}
