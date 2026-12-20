<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261220123000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute les catégories, activités, séances et réservations d’activités.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE activite_categorie (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(80) NOT NULL, slug VARCHAR(100) NOT NULL, description CLOB DEFAULT NULL, icon VARCHAR(50) NOT NULL, is_active BOOLEAN NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_A89A78F5E237E06 ON activite_categorie (name)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_A89A78F989D9B62 ON activite_categorie (slug)');

        $this->addSql('CREATE TABLE activite (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(120) NOT NULL, slug VARCHAR(140) NOT NULL, short_description VARCHAR(255) NOT NULL, description CLOB NOT NULL, price NUMERIC(10, 2) NOT NULL, duration_minutes SMALLINT NOT NULL, image VARCHAR(255) DEFAULT NULL, location VARCHAR(120) NOT NULL, capacity SMALLINT NOT NULL, is_available BOOLEAN NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, category_id INTEGER NOT NULL, CONSTRAINT FK_B875551512469DE2 FOREIGN KEY (category_id) REFERENCES activite_categorie (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_B87555155E237E06 ON activite (name)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_B8755515989D9B62 ON activite (slug)');
        $this->addSql('CREATE INDEX IDX_B875551512469DE2 ON activite (category_id)');

        $this->addSql('CREATE TABLE activite_session (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, starts_at DATETIME NOT NULL, ends_at DATETIME NOT NULL, capacity SMALLINT NOT NULL, reserved_participants INTEGER NOT NULL, is_available BOOLEAN NOT NULL, activity_id INTEGER NOT NULL, CONSTRAINT FK_9AE2125181C06096 FOREIGN KEY (activity_id) REFERENCES activite (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX uniq_activite_session_start ON activite_session (activity_id, starts_at)');
        $this->addSql('CREATE INDEX idx_activite_session_start ON activite_session (starts_at, is_available)');
        $this->addSql('CREATE INDEX IDX_9AE2125181C06096 ON activite_session (activity_id)');

        $this->addSql('CREATE TABLE activite_reservation (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, reference VARCHAR(20) NOT NULL, participants SMALLINT NOT NULL, unit_price NUMERIC(10, 2) NOT NULL, total_price NUMERIC(10, 2) NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, user_id INTEGER NOT NULL, session_id INTEGER NOT NULL, CONSTRAINT FK_62FB3C78A76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_62FB3C78613FECDF FOREIGN KEY (session_id) REFERENCES activite_session (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_62FB3C78AEA34913 ON activite_reservation (reference)');
        $this->addSql('CREATE INDEX IDX_62FB3C78A76ED395 ON activite_reservation (user_id)');
        $this->addSql('CREATE INDEX IDX_62FB3C78613FECDF ON activite_reservation (session_id)');
        $this->addSql('CREATE INDEX idx_activite_reservation_status ON activite_reservation (status, created_at)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE activite_reservation');
        $this->addSql('DROP TABLE activite_session');
        $this->addSql('DROP TABLE activite');
        $this->addSql('DROP TABLE activite_categorie');
    }
}
