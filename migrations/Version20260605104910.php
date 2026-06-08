<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260605104910 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE categorie (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(100) NOT NULL, description VARCHAR(255) DEFAULT NULL, slug VARCHAR(100) NOT NULL, ordre INT NOT NULL, visible TINYINT NOT NULL, UNIQUE INDEX UNIQ_497DD6346C6E55B5 (nom), UNIQUE INDEX UNIQ_497DD634989D9B62 (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE reponse (id INT AUTO_INCREMENT NOT NULL, contenu LONGTEXT NOT NULL, date_creation DATETIME NOT NULL, date_modification DATETIME NOT NULL, est_reponse_acceptee TINYINT NOT NULL, nombre_utiles INT NOT NULL, question_id INT NOT NULL, auteur_id INT NOT NULL, INDEX IDX_5FB6DEC71E27F6BF (question_id), INDEX IDX_5FB6DEC760BB6FE6 (auteur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE reponse ADD CONSTRAINT FK_5FB6DEC71E27F6BF FOREIGN KEY (question_id) REFERENCES question (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE reponse ADD CONSTRAINT FK_5FB6DEC760BB6FE6 FOREIGN KEY (auteur_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE conversation RENAME INDEX idx_conv_p1 TO IDX_8A8E26E9B29A9963');
        $this->addSql('ALTER TABLE conversation RENAME INDEX idx_conv_p2 TO IDX_8A8E26E9A02F368D');
        $this->addSql('ALTER TABLE conversation RENAME INDEX idx_conv_offre TO IDX_8A8E26E94CC8505A');
        $this->addSql('ALTER TABLE creneau RENAME INDEX idx_creneau_proprietaire TO IDX_F9668B5F76C50E4A');
        $this->addSql('ALTER TABLE message_interne RENAME INDEX idx_msg_conv TO IDX_B04DAC909AC0396');
        $this->addSql('ALTER TABLE message_interne RENAME INDEX idx_msg_exp TO IDX_B04DAC9010335F61');
        $this->addSql('ALTER TABLE offre RENAME INDEX idx_offre_proprietaire TO IDX_AF86866F76C50E4A');
        $this->addSql('ALTER TABLE question ADD contenu LONGTEXT NOT NULL, ADD description LONGTEXT DEFAULT NULL, ADD statut VARCHAR(20) NOT NULL, ADD moderation VARCHAR(20) NOT NULL, ADD date_creation DATETIME NOT NULL, ADD date_modification DATETIME NOT NULL, ADD nombre_vues INT NOT NULL, ADD nombre_utiles INT NOT NULL, ADD auteur_id INT NOT NULL, ADD categorie_id INT NOT NULL, DROP question, CHANGE titre titre VARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE question ADD CONSTRAINT FK_B6F7494E60BB6FE6 FOREIGN KEY (auteur_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE question ADD CONSTRAINT FK_B6F7494EBCF5E72D FOREIGN KEY (categorie_id) REFERENCES categorie (id)');
        $this->addSql('CREATE INDEX IDX_B6F7494E60BB6FE6 ON question (auteur_id)');
        $this->addSql('CREATE INDEX IDX_B6F7494EBCF5E72D ON question (categorie_id)');
        $this->addSql('ALTER TABLE rendezvous RENAME INDEX uniq_rendezvous_creneau TO UNIQ_C09A9BA87D0729A9');
        $this->addSql('ALTER TABLE reservation_offre RENAME INDEX idx_res_offre TO IDX_ECF956C84CC8505A');
        $this->addSql('ALTER TABLE reservation_offre RENAME INDEX idx_res_acheteur TO IDX_ECF956C896A7BB5F');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE reponse DROP FOREIGN KEY FK_5FB6DEC71E27F6BF');
        $this->addSql('ALTER TABLE reponse DROP FOREIGN KEY FK_5FB6DEC760BB6FE6');
        $this->addSql('DROP TABLE categorie');
        $this->addSql('DROP TABLE reponse');
        $this->addSql('ALTER TABLE conversation RENAME INDEX idx_8a8e26e94cc8505a TO IDX_CONV_OFFRE');
        $this->addSql('ALTER TABLE conversation RENAME INDEX idx_8a8e26e9a02f368d TO IDX_CONV_P2');
        $this->addSql('ALTER TABLE conversation RENAME INDEX idx_8a8e26e9b29a9963 TO IDX_CONV_P1');
        $this->addSql('ALTER TABLE creneau RENAME INDEX idx_f9668b5f76c50e4a TO IDX_CRENEAU_PROPRIETAIRE');
        $this->addSql('ALTER TABLE message_interne RENAME INDEX idx_b04dac9010335f61 TO IDX_MSG_EXP');
        $this->addSql('ALTER TABLE message_interne RENAME INDEX idx_b04dac909ac0396 TO IDX_MSG_CONV');
        $this->addSql('ALTER TABLE offre RENAME INDEX idx_af86866f76c50e4a TO IDX_OFFRE_PROPRIETAIRE');
        $this->addSql('ALTER TABLE question DROP FOREIGN KEY FK_B6F7494E60BB6FE6');
        $this->addSql('ALTER TABLE question DROP FOREIGN KEY FK_B6F7494EBCF5E72D');
        $this->addSql('DROP INDEX IDX_B6F7494E60BB6FE6 ON question');
        $this->addSql('DROP INDEX IDX_B6F7494EBCF5E72D ON question');
        $this->addSql('ALTER TABLE question ADD question VARCHAR(255) NOT NULL, DROP contenu, DROP description, DROP statut, DROP moderation, DROP date_creation, DROP date_modification, DROP nombre_vues, DROP nombre_utiles, DROP auteur_id, DROP categorie_id, CHANGE titre titre VARCHAR(50) NOT NULL');
        $this->addSql('ALTER TABLE rendezvous RENAME INDEX uniq_c09a9ba87d0729a9 TO UNIQ_RENDEZVOUS_CRENEAU');
        $this->addSql('ALTER TABLE reservation_offre RENAME INDEX idx_ecf956c84cc8505a TO IDX_RES_OFFRE');
        $this->addSql('ALTER TABLE reservation_offre RENAME INDEX idx_ecf956c896a7bb5f TO IDX_RES_ACHETEUR');
    }
}
