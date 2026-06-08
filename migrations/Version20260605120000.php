<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260605120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add user profile fields, creneaux, offres, messaging and missing rendezvous columns';
    }

    public function up(Schema $schema): void
    {
        $userTable = $schema->getTable('user');
        if (!$userTable->hasColumn('nom_utilisateur')) {
            $this->addSql('ALTER TABLE `user` ADD nom_utilisateur VARCHAR(50) DEFAULT NULL, ADD pseudonyme VARCHAR(100) DEFAULT NULL');
            $this->addSql('UPDATE `user` SET nom_utilisateur = CONCAT("user", id), pseudonyme = CONCAT("Utilisateur ", id) WHERE nom_utilisateur IS NULL');
            $this->addSql('ALTER TABLE `user` MODIFY nom_utilisateur VARCHAR(50) NOT NULL, MODIFY pseudonyme VARCHAR(100) NOT NULL');
            $this->addSql('CREATE UNIQUE INDEX UNIQ_NOM_UTILISATEUR ON `user` (nom_utilisateur)');
        }

        $rdvTable = $schema->getTable('rendezvous');
        if (!$rdvTable->hasColumn('duree')) {
            $this->addSql('ALTER TABLE rendezvous ADD duree INT DEFAULT 60 NOT NULL');
        }
        if (!$rdvTable->hasColumn('statut')) {
            $this->addSql('ALTER TABLE rendezvous ADD statut VARCHAR(50) DEFAULT \'attente_admin\' NOT NULL');
        }
        if (!$rdvTable->hasColumn('code_validation')) {
            $this->addSql('ALTER TABLE rendezvous ADD code_validation VARCHAR(10) DEFAULT NULL');
        }
        if (!$rdvTable->hasColumn('motif_refus')) {
            $this->addSql('ALTER TABLE rendezvous ADD motif_refus VARCHAR(255) DEFAULT NULL');
        }

        if (!$schema->hasTable('creneau')) {
            $this->addSql('CREATE TABLE creneau (id INT AUTO_INCREMENT NOT NULL, proprietaire_id INT NOT NULL, horaire DATETIME NOT NULL, duree INT NOT NULL, disponible TINYINT(1) NOT NULL, INDEX IDX_CRENEAU_PROPRIETAIRE (proprietaire_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
            $this->addSql('ALTER TABLE creneau ADD CONSTRAINT FK_CRENEAU_PROPRIETAIRE FOREIGN KEY (proprietaire_id) REFERENCES `user` (id) ON DELETE CASCADE');
        }

        if (!$rdvTable->hasColumn('creneau_id')) {
            $this->addSql('ALTER TABLE rendezvous ADD creneau_id INT DEFAULT NULL');
            $this->addSql('ALTER TABLE rendezvous ADD CONSTRAINT FK_RENDEZVOUS_CRENEAU FOREIGN KEY (creneau_id) REFERENCES creneau (id) ON DELETE SET NULL');
            $this->addSql('CREATE UNIQUE INDEX UNIQ_RENDEZVOUS_CRENEAU ON rendezvous (creneau_id)');
        }

        if (!$schema->hasTable('offre')) {
            $this->addSql('CREATE TABLE offre (id INT AUTO_INCREMENT NOT NULL, proprietaire_id INT NOT NULL, titre VARCHAR(255) NOT NULL, description LONGTEXT NOT NULL, prix NUMERIC(10, 2) DEFAULT NULL, statut VARCHAR(50) NOT NULL, date_creation DATETIME NOT NULL, INDEX IDX_OFFRE_PROPRIETAIRE (proprietaire_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
            $this->addSql('ALTER TABLE offre ADD CONSTRAINT FK_OFFRE_PROPRIETAIRE FOREIGN KEY (proprietaire_id) REFERENCES `user` (id) ON DELETE CASCADE');
        }

        if (!$schema->hasTable('reservation_offre')) {
            $this->addSql('CREATE TABLE reservation_offre (id INT AUTO_INCREMENT NOT NULL, offre_id INT NOT NULL, acheteur_id INT NOT NULL, date_reservation DATETIME NOT NULL, statut VARCHAR(50) NOT NULL, INDEX IDX_RES_OFFRE (offre_id), INDEX IDX_RES_ACHETEUR (acheteur_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
            $this->addSql('ALTER TABLE reservation_offre ADD CONSTRAINT FK_RES_OFFRE FOREIGN KEY (offre_id) REFERENCES offre (id) ON DELETE CASCADE');
            $this->addSql('ALTER TABLE reservation_offre ADD CONSTRAINT FK_RES_ACHETEUR FOREIGN KEY (acheteur_id) REFERENCES `user` (id) ON DELETE CASCADE');
        }

        if (!$schema->hasTable('conversation')) {
            $this->addSql('CREATE TABLE conversation (id INT AUTO_INCREMENT NOT NULL, participant1_id INT NOT NULL, participant2_id INT NOT NULL, offre_id INT DEFAULT NULL, updated_at DATETIME NOT NULL, INDEX IDX_CONV_P1 (participant1_id), INDEX IDX_CONV_P2 (participant2_id), INDEX IDX_CONV_OFFRE (offre_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
            $this->addSql('ALTER TABLE conversation ADD CONSTRAINT FK_CONV_P1 FOREIGN KEY (participant1_id) REFERENCES `user` (id) ON DELETE CASCADE');
            $this->addSql('ALTER TABLE conversation ADD CONSTRAINT FK_CONV_P2 FOREIGN KEY (participant2_id) REFERENCES `user` (id) ON DELETE CASCADE');
            $this->addSql('ALTER TABLE conversation ADD CONSTRAINT FK_CONV_OFFRE FOREIGN KEY (offre_id) REFERENCES offre (id) ON DELETE SET NULL');
        }

        if (!$schema->hasTable('message_interne')) {
            $this->addSql('CREATE TABLE message_interne (id INT AUTO_INCREMENT NOT NULL, conversation_id INT NOT NULL, expediteur_id INT NOT NULL, contenu LONGTEXT NOT NULL, envoye_le DATETIME NOT NULL, lu TINYINT(1) NOT NULL, INDEX IDX_MSG_CONV (conversation_id), INDEX IDX_MSG_EXP (expediteur_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
            $this->addSql('ALTER TABLE message_interne ADD CONSTRAINT FK_MSG_CONV FOREIGN KEY (conversation_id) REFERENCES conversation (id) ON DELETE CASCADE');
            $this->addSql('ALTER TABLE message_interne ADD CONSTRAINT FK_MSG_EXP FOREIGN KEY (expediteur_id) REFERENCES `user` (id) ON DELETE CASCADE');
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE message_interne DROP FOREIGN KEY FK_MSG_CONV');
        $this->addSql('ALTER TABLE message_interne DROP FOREIGN KEY FK_MSG_EXP');
        $this->addSql('DROP TABLE message_interne');

        $this->addSql('ALTER TABLE conversation DROP FOREIGN KEY FK_CONV_P1');
        $this->addSql('ALTER TABLE conversation DROP FOREIGN KEY FK_CONV_P2');
        $this->addSql('ALTER TABLE conversation DROP FOREIGN KEY FK_CONV_OFFRE');
        $this->addSql('DROP TABLE conversation');

        $this->addSql('ALTER TABLE reservation_offre DROP FOREIGN KEY FK_RES_OFFRE');
        $this->addSql('ALTER TABLE reservation_offre DROP FOREIGN KEY FK_RES_ACHETEUR');
        $this->addSql('DROP TABLE reservation_offre');

        $this->addSql('ALTER TABLE offre DROP FOREIGN KEY FK_OFFRE_PROPRIETAIRE');
        $this->addSql('DROP TABLE offre');

        $this->addSql('ALTER TABLE rendezvous DROP FOREIGN KEY FK_RENDEZVOUS_CRENEAU');
        $this->addSql('DROP INDEX UNIQ_RENDEZVOUS_CRENEAU ON rendezvous');
        $this->addSql('ALTER TABLE rendezvous DROP creneau_id, DROP duree, DROP statut, DROP code_validation, DROP motif_refus');

        $this->addSql('ALTER TABLE creneau DROP FOREIGN KEY FK_CRENEAU_PROPRIETAIRE');
        $this->addSql('DROP TABLE creneau');

        $this->addSql('DROP INDEX UNIQ_NOM_UTILISATEUR ON `user`');
        $this->addSql('ALTER TABLE `user` DROP nom_utilisateur, DROP pseudonyme');
    }
}
