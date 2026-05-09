<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260507000002 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add metric_analysis and metric_analyzed_at to metrics';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE metrics ADD metric_analysis JSON DEFAULT NULL');
        $this->addSql('ALTER TABLE metrics ADD metric_analyzed_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE metrics DROP metric_analysis');
        $this->addSql('ALTER TABLE metrics DROP metric_analyzed_at');
    }
}
