<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration conservée dans l’historique : le schéma initial est déjà créé par
 * Version20261123215746. Cette version ne doit ni recréer ni supprimer ces tables.
 */
final class Version20261219154644 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Migration redondante : le schéma initial est déjà créé.';
    }

    public function up(Schema $schema): void
    {
    }

    public function down(Schema $schema): void
    {
    }
}
