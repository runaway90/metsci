<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260508000002 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE project_invitations (
                id          SERIAL NOT NULL,
                project_id  INT NOT NULL,
                email       VARCHAR(180) NOT NULL,
                role        VARCHAR(20) NOT NULL DEFAULT 'viewer',
                token       VARCHAR(64) NOT NULL,
                created_at  TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                accepted_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL,
                PRIMARY KEY(id),
                CONSTRAINT uniq_invitation_token UNIQUE (token),
                CONSTRAINT fk_inv_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
            )
        SQL);
        $this->addSql("COMMENT ON COLUMN project_invitations.created_at  IS '(DC2Type:datetime_immutable)'");
        $this->addSql("COMMENT ON COLUMN project_invitations.accepted_at IS '(DC2Type:datetime_immutable)'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE project_invitations');
    }
}
