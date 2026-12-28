<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20230406121229 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // la migration Version20220630133859 a déjà pu ajouter cette colonne :
        // sans ce test, l'installation s'arrêtait sur "Duplicate column name 'slug'"
        if (!$schema->getTable('annonce')->hasColumn('slug')) {
            $this->addSql('ALTER TABLE annonce ADD slug VARCHAR(255) NOT NULL');
        }
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE annonce DROP slug');
    }
}
