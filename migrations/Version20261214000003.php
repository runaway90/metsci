<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261214000003 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add metric targets, TOTP secret, and checkpoint_comments table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE metrics ADD COLUMN target NUMERIC(15,4) DEFAULT NULL');
        $this->addSql('ALTER TABLE metrics ADD COLUMN target_direction VARCHAR(10) NOT NULL DEFAULT \'up\'');

        $this->addSql('ALTER TABLE users ADD COLUMN totp_secret VARCHAR(255) DEFAULT NULL');

        $this->addSql('CREATE TABLE checkpoint_comments (
            id SERIAL NOT NULL,
            checkpoint_id INT NOT NULL,
            author_id INT NOT NULL,
            content TEXT NOT NULL,
            created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
            PRIMARY KEY(id)
        )');
        $this->addSql('COMMENT ON COLUMN checkpoint_comments.created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('ALTER TABLE checkpoint_comments ADD CONSTRAINT FK_CC56F19F20C0FBD5 FOREIGN KEY (checkpoint_id) REFERENCES checkpoints (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE checkpoint_comments ADD CONSTRAINT FK_CC56F19FF675F31B FOREIGN KEY (author_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX IDX_CC56F19F20C0FBD5 ON checkpoint_comments (checkpoint_id)');
        $this->addSql('CREATE INDEX IDX_CC56F19FF675F31B ON checkpoint_comments (author_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE checkpoint_comments');
        $this->addSql('ALTER TABLE users DROP COLUMN totp_secret');
        $this->addSql('ALTER TABLE metrics DROP COLUMN target_direction');
        $this->addSql('ALTER TABLE metrics DROP COLUMN target');
    }
}
