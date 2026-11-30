<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261130211126 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Crée le schéma initial de la médiathèque';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE abonnement (id INT AUTO_INCREMENT NOT NULL, date_debut DATE NOT NULL, date_fin DATE NOT NULL, utilisateur_id INT NOT NULL, formule_id INT NOT NULL, INDEX IDX_351268BBFB88E14F (utilisateur_id), INDEX IDX_351268BB2A68F4D1 (formule_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE contribution (id INT AUTO_INCREMENT NOT NULL, role VARCHAR(20) NOT NULL, edition_id INT NOT NULL, personne_id INT NOT NULL, UNIQUE INDEX UNIQ_EA351E1574281A5EA21BD11257698A6A (edition_id, personne_id, role), INDEX IDX_EA351E1574281A5E (edition_id), INDEX IDX_EA351E15A21BD112 (personne_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE edition (id INT AUTO_INCREMENT NOT NULL, isbn VARCHAR(13) DEFAULT NULL, support VARCHAR(20) NOT NULL, editeur VARCHAR(150) DEFAULT NULL, annee_publication INT DEFAULT NULL, langue VARCHAR(50) DEFAULT NULL, couverture_url VARCHAR(500) DEFAULT NULL, oeuvre_id INT NOT NULL, UNIQUE INDEX UNIQ_A891181FCC1CF4E6 (isbn), INDEX IDX_A891181F88194DE8 (oeuvre_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE exemplaire (id INT AUTO_INCREMENT NOT NULL, code_barres VARCHAR(30) NOT NULL, statut VARCHAR(20) NOT NULL, edition_id INT NOT NULL, site_rattachement_id INT NOT NULL, site_actuel_id INT NOT NULL, UNIQUE INDEX UNIQ_5EF83C9268EF62E0 (code_barres), INDEX IDX_5EF83C9274281A5E (edition_id), INDEX IDX_5EF83C9267D5E16 (site_rattachement_id), INDEX IDX_5EF83C926F95948A (site_actuel_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE formule (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(100) NOT NULL, max_prets INT NOT NULL, duree_pret_jours INT NOT NULL, max_prolongations INT NOT NULL, prix_centimes INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE oeuvre (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(255) NOT NULL, description VARCHAR(2000) DEFAULT NULL, annee_creation INT DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE oeuvre_auteur (oeuvre_id INT NOT NULL, personne_id INT NOT NULL, INDEX IDX_C57F95AE88194DE8 (oeuvre_id), INDEX IDX_C57F95AEA21BD112 (personne_id), PRIMARY KEY (oeuvre_id, personne_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE penalite (id INT AUTO_INCREMENT NOT NULL, motif VARCHAR(20) NOT NULL, montant_centimes INT NOT NULL, payee_le DATETIME DEFAULT NULL, pret_id INT NOT NULL, INDEX IDX_C62D8C5D1B61704B (pret_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE personne (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(100) NOT NULL, prenom VARCHAR(100) DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE pret (id INT AUTO_INCREMENT NOT NULL, date_emprunt DATE NOT NULL, date_retour_prevue DATE NOT NULL, date_retour DATE DEFAULT NULL, nb_prolongations INT NOT NULL, utilisateur_id INT NOT NULL, exemplaire_id INT NOT NULL, INDEX IDX_52ECE979FB88E14F (utilisateur_id), INDEX IDX_52ECE9795843AA21 (exemplaire_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE reservation (id INT AUTO_INCREMENT NOT NULL, cree_le DATETIME NOT NULL, statut VARCHAR(20) NOT NULL, expire_le DATETIME DEFAULT NULL, utilisateur_id INT NOT NULL, edition_id INT NOT NULL, site_retrait_id INT NOT NULL, exemplaire_id INT DEFAULT NULL, INDEX IDX_42C84955FB88E14F (utilisateur_id), INDEX IDX_42C8495574281A5E (edition_id), INDEX IDX_42C849555EF1CABF (site_retrait_id), INDEX IDX_42C849555843AA21 (exemplaire_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE site (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(100) NOT NULL, adresse VARCHAR(255) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE transfert (id INT AUTO_INCREMENT NOT NULL, expedie_le DATETIME NOT NULL, recu_le DATETIME DEFAULT NULL, exemplaire_id INT NOT NULL, site_depart_id INT NOT NULL, site_arrivee_id INT NOT NULL, INDEX IDX_1E4EACBB5843AA21 (exemplaire_id), INDEX IDX_1E4EACBBC808883E (site_depart_id), INDEX IDX_1E4EACBBCAF9F187 (site_arrivee_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE utilisateur (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, nom VARCHAR(100) NOT NULL, prenom VARCHAR(100) NOT NULL, roles JSON NOT NULL, mot_de_passe VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_1D1C63B3E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE abonnement ADD CONSTRAINT FK_351268BBFB88E14F FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE abonnement ADD CONSTRAINT FK_351268BB2A68F4D1 FOREIGN KEY (formule_id) REFERENCES formule (id)');
        $this->addSql('ALTER TABLE contribution ADD CONSTRAINT FK_EA351E1574281A5E FOREIGN KEY (edition_id) REFERENCES edition (id)');
        $this->addSql('ALTER TABLE contribution ADD CONSTRAINT FK_EA351E15A21BD112 FOREIGN KEY (personne_id) REFERENCES personne (id)');
        $this->addSql('ALTER TABLE edition ADD CONSTRAINT FK_A891181F88194DE8 FOREIGN KEY (oeuvre_id) REFERENCES oeuvre (id)');
        $this->addSql('ALTER TABLE exemplaire ADD CONSTRAINT FK_5EF83C9274281A5E FOREIGN KEY (edition_id) REFERENCES edition (id)');
        $this->addSql('ALTER TABLE exemplaire ADD CONSTRAINT FK_5EF83C9267D5E16 FOREIGN KEY (site_rattachement_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE exemplaire ADD CONSTRAINT FK_5EF83C926F95948A FOREIGN KEY (site_actuel_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE oeuvre_auteur ADD CONSTRAINT FK_C57F95AE88194DE8 FOREIGN KEY (oeuvre_id) REFERENCES oeuvre (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE oeuvre_auteur ADD CONSTRAINT FK_C57F95AEA21BD112 FOREIGN KEY (personne_id) REFERENCES personne (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE penalite ADD CONSTRAINT FK_C62D8C5D1B61704B FOREIGN KEY (pret_id) REFERENCES pret (id)');
        $this->addSql('ALTER TABLE pret ADD CONSTRAINT FK_52ECE979FB88E14F FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE pret ADD CONSTRAINT FK_52ECE9795843AA21 FOREIGN KEY (exemplaire_id) REFERENCES exemplaire (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C84955FB88E14F FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C8495574281A5E FOREIGN KEY (edition_id) REFERENCES edition (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C849555EF1CABF FOREIGN KEY (site_retrait_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C849555843AA21 FOREIGN KEY (exemplaire_id) REFERENCES exemplaire (id)');
        $this->addSql('ALTER TABLE transfert ADD CONSTRAINT FK_1E4EACBB5843AA21 FOREIGN KEY (exemplaire_id) REFERENCES exemplaire (id)');
        $this->addSql('ALTER TABLE transfert ADD CONSTRAINT FK_1E4EACBBC808883E FOREIGN KEY (site_depart_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE transfert ADD CONSTRAINT FK_1E4EACBBCAF9F187 FOREIGN KEY (site_arrivee_id) REFERENCES site (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE abonnement DROP FOREIGN KEY FK_351268BBFB88E14F');
        $this->addSql('ALTER TABLE abonnement DROP FOREIGN KEY FK_351268BB2A68F4D1');
        $this->addSql('ALTER TABLE contribution DROP FOREIGN KEY FK_EA351E1574281A5E');
        $this->addSql('ALTER TABLE contribution DROP FOREIGN KEY FK_EA351E15A21BD112');
        $this->addSql('ALTER TABLE edition DROP FOREIGN KEY FK_A891181F88194DE8');
        $this->addSql('ALTER TABLE exemplaire DROP FOREIGN KEY FK_5EF83C9274281A5E');
        $this->addSql('ALTER TABLE exemplaire DROP FOREIGN KEY FK_5EF83C9267D5E16');
        $this->addSql('ALTER TABLE exemplaire DROP FOREIGN KEY FK_5EF83C926F95948A');
        $this->addSql('ALTER TABLE oeuvre_auteur DROP FOREIGN KEY FK_C57F95AE88194DE8');
        $this->addSql('ALTER TABLE oeuvre_auteur DROP FOREIGN KEY FK_C57F95AEA21BD112');
        $this->addSql('ALTER TABLE penalite DROP FOREIGN KEY FK_C62D8C5D1B61704B');
        $this->addSql('ALTER TABLE pret DROP FOREIGN KEY FK_52ECE979FB88E14F');
        $this->addSql('ALTER TABLE pret DROP FOREIGN KEY FK_52ECE9795843AA21');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C84955FB88E14F');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C8495574281A5E');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C849555EF1CABF');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C849555843AA21');
        $this->addSql('ALTER TABLE transfert DROP FOREIGN KEY FK_1E4EACBB5843AA21');
        $this->addSql('ALTER TABLE transfert DROP FOREIGN KEY FK_1E4EACBBC808883E');
        $this->addSql('ALTER TABLE transfert DROP FOREIGN KEY FK_1E4EACBBCAF9F187');
        $this->addSql('DROP TABLE abonnement');
        $this->addSql('DROP TABLE contribution');
        $this->addSql('DROP TABLE edition');
        $this->addSql('DROP TABLE exemplaire');
        $this->addSql('DROP TABLE formule');
        $this->addSql('DROP TABLE oeuvre');
        $this->addSql('DROP TABLE oeuvre_auteur');
        $this->addSql('DROP TABLE penalite');
        $this->addSql('DROP TABLE personne');
        $this->addSql('DROP TABLE pret');
        $this->addSql('DROP TABLE reservation');
        $this->addSql('DROP TABLE site');
        $this->addSql('DROP TABLE transfert');
        $this->addSql('DROP TABLE utilisateur');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
