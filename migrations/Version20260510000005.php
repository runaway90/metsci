<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260510000005 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add per-project social media enable flags (Facebook, Instagram, LinkedIn)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE projects ADD facebook_enabled BOOLEAN NOT NULL DEFAULT FALSE');
        $this->addSql('ALTER TABLE projects ADD instagram_enabled BOOLEAN NOT NULL DEFAULT FALSE');
        $this->addSql('ALTER TABLE projects ADD linkedin_enabled BOOLEAN NOT NULL DEFAULT FALSE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE projects DROP facebook_enabled');
        $this->addSql('ALTER TABLE projects DROP instagram_enabled');
        $this->addSql('ALTER TABLE projects DROP linkedin_enabled');
    }
}
