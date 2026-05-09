<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260507000005 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add email template customisation fields to projects';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE projects
            ADD COLUMN notify_subject_prefix      VARCHAR(100)    DEFAULT '[MetSci]',
            ADD COLUMN notify_custom_message      TEXT,
            ADD COLUMN notify_custom_footer       TEXT,
            ADD COLUMN notify_include_project_info BOOLEAN NOT NULL DEFAULT TRUE,
            ADD COLUMN notify_include_manager_info BOOLEAN NOT NULL DEFAULT TRUE
        ");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE projects
            DROP COLUMN notify_subject_prefix,
            DROP COLUMN notify_custom_message,
            DROP COLUMN notify_custom_footer,
            DROP COLUMN notify_include_project_info,
            DROP COLUMN notify_include_manager_info
        ');
    }
}
