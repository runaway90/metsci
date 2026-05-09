<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260507000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add trends_analysis and trends_analyzed_at to projects';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE projects ADD trends_analysis JSON DEFAULT NULL');
        $this->addSql('ALTER TABLE projects ADD trends_analyzed_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE projects DROP trends_analysis');
        $this->addSql('ALTER TABLE projects DROP trends_analyzed_at');
    }
}
