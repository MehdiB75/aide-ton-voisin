<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Prépare la connexion avec Google. Les membres déjà en base ne changent pas.
 */
final class Version20261223060000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Connexion avec Google : identifiant Google, et mot de passe facultatif';
    }

    public function up(Schema $schema): void
    {
        // google_id : l'identifiant du membre chez Google, vide pour les autres
        // password : peut être vide, car un membre inscrit avec Google n'en a pas
        $this->addSql('ALTER TABLE user ADD google_id VARCHAR(255) DEFAULT NULL, CHANGE password password VARCHAR(255) DEFAULT NULL');
        // UNIQUE : un compte Google ne peut ouvrir qu'un seul compte du site
        $this->addSql('CREATE UNIQUE INDEX UNIQ_8D93D64976F5C865 ON user (google_id)');
    }

    public function down(Schema $schema): void
    {
        // un mot de passe vide ne permet pas de se connecter
        $this->addSql('UPDATE user SET password = \'\' WHERE password IS NULL');
        $this->addSql('DROP INDEX UNIQ_8D93D64976F5C865 ON user');
        $this->addSql('ALTER TABLE user DROP google_id, CHANGE password password VARCHAR(255) NOT NULL');
    }
}
