<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261215000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add webhook_deliveries table for delivery history and retry tracking';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE webhook_deliveries (
            id SERIAL NOT NULL,
            webhook_id INT NOT NULL,
            event VARCHAR(64) NOT NULL,
            http_status INT DEFAULT NULL,
            success BOOLEAN NOT NULL DEFAULT FALSE,
            error_message TEXT DEFAULT NULL,
            attempt INT NOT NULL DEFAULT 1,
            created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
            PRIMARY KEY(id)
        )');
        $this->addSql('COMMENT ON COLUMN webhook_deliveries.created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('ALTER TABLE webhook_deliveries ADD CONSTRAINT FK_WD_WEBHOOK FOREIGN KEY (webhook_id) REFERENCES webhooks (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX idx_wdel_webhook_created ON webhook_deliveries (webhook_id, created_at)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE webhook_deliveries');
    }
}
