<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260511120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Update rendezvous table: rename client column, add name fields and user foreign key';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE rendezvous CHANGE client type_rendezvous VARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE rendezvous ADD nom VARCHAR(255) NOT NULL, ADD prenom VARCHAR(255) NOT NULL, ADD user_id INT NOT NULL');
        $this->addSql('ALTER TABLE rendezvous ADD CONSTRAINT FK_RENDEZVOUS_USER FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('CREATE INDEX IDX_RENDEZVOUS_USER ON rendezvous (user_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE rendezvous DROP FOREIGN KEY FK_RENDEZVOUS_USER');
        $this->addSql('DROP INDEX IDX_RENDEZVOUS_USER ON rendezvous');
        $this->addSql('ALTER TABLE rendezvous DROP nom, DROP prenom, DROP user_id');
        $this->addSql('ALTER TABLE rendezvous CHANGE type_rendezvous client VARCHAR(255) NOT NULL');
    }
}
