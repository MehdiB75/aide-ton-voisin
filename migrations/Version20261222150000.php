<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Supprime l'ancien champ "slug", absent des entités Annonce et Category.
 * Comme il était obligatoire en base, il empêchait d'enregistrer une annonce.
 */
final class Version20261222150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Supprime la colonne slug, qui n\'est plus utilisée';
    }

    public function up(Schema $schema): void
    {
        foreach (['annonce', 'category'] as $table) {
            if ($schema->getTable($table)->hasColumn('slug')) {
                $this->addSql('ALTER TABLE '.$table.' DROP slug');
            }
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE annonce ADD slug VARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE category ADD slug VARCHAR(255) NOT NULL');
    }
}
