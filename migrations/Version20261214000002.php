<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261214000002 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add OAuth fields to users, public slug to projects, api_tokens and webhooks tables';
    }

    public function up(Schema $schema): void
    {
        // User: OAuth fields + nullable password
        $this->addSql('ALTER TABLE users ALTER COLUMN password DROP NOT NULL');
        $this->addSql('ALTER TABLE users ADD COLUMN google_id VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE users ADD COLUMN github_id VARCHAR(255) DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_1483A5E9B5082AEB ON users (google_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_1483A5E9E18B61F3 ON users (github_id)');

        // Project: public page fields
        $this->addSql('ALTER TABLE projects ADD COLUMN is_public BOOLEAN NOT NULL DEFAULT FALSE');
        $this->addSql('ALTER TABLE projects ADD COLUMN slug VARCHAR(255) DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_5C93B3A4989D9B62 ON projects (slug)');

        // API tokens
        $this->addSql('CREATE TABLE api_tokens (
            id SERIAL NOT NULL,
            user_id INT NOT NULL,
            name VARCHAR(255) NOT NULL,
            token_hash VARCHAR(64) NOT NULL,
            scopes JSON NOT NULL,
            created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
            last_used_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL,
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_2CAB777EDBEA8E09 ON api_tokens (token_hash)');
        $this->addSql('ALTER TABLE api_tokens ADD CONSTRAINT FK_2CAB777EA76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('COMMENT ON COLUMN api_tokens.created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN api_tokens.last_used_at IS \'(DC2Type:datetime_immutable)\'');

        // Webhooks
        $this->addSql('CREATE TABLE webhooks (
            id SERIAL NOT NULL,
            user_id INT NOT NULL,
            url VARCHAR(2048) NOT NULL,
            events JSON NOT NULL,
            secret VARCHAR(255) DEFAULT NULL,
            is_active BOOLEAN NOT NULL DEFAULT TRUE,
            created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
            last_fired_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL,
            last_status INT DEFAULT NULL,
            PRIMARY KEY(id)
        )');
        $this->addSql('ALTER TABLE webhooks ADD CONSTRAINT FK_8F8C8D6DA76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('COMMENT ON COLUMN webhooks.created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN webhooks.last_fired_at IS \'(DC2Type:datetime_immutable)\'');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE webhooks');
        $this->addSql('DROP TABLE api_tokens');
        $this->addSql('DROP INDEX UNIQ_5C93B3A4989D9B62');
        $this->addSql('ALTER TABLE projects DROP COLUMN slug');
        $this->addSql('ALTER TABLE projects DROP COLUMN is_public');
        $this->addSql('DROP INDEX UNIQ_1483A5E9B5082AEB');
        $this->addSql('DROP INDEX UNIQ_1483A5E9E18B61F3');
        $this->addSql('ALTER TABLE users DROP COLUMN google_id');
        $this->addSql('ALTER TABLE users DROP COLUMN github_id');
        $this->addSql('ALTER TABLE users ALTER COLUMN password SET NOT NULL');
    }
}
