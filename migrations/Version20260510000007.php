<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260510000007 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE social_posts (
            id SERIAL NOT NULL,
            project_id INT NOT NULL,
            author_id INT NOT NULL,
            source_checkpoint_id INT DEFAULT NULL,
            content TEXT NOT NULL,
            platforms JSON NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT \'draft\',
            publish_results JSON DEFAULT NULL,
            created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
            updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL,
            published_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL,
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE INDEX IDX_social_posts_project ON social_posts (project_id)');
        $this->addSql('CREATE INDEX IDX_social_posts_author ON social_posts (author_id)');
        $this->addSql('ALTER TABLE social_posts ADD CONSTRAINT FK_social_posts_project FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE social_posts ADD CONSTRAINT FK_social_posts_author FOREIGN KEY (author_id) REFERENCES "users" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE social_posts ADD CONSTRAINT FK_social_posts_checkpoint FOREIGN KEY (source_checkpoint_id) REFERENCES checkpoints (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('COMMENT ON COLUMN social_posts.created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN social_posts.updated_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN social_posts.published_at IS \'(DC2Type:datetime_immutable)\'');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE social_posts');
    }
}
