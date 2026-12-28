<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Ajoute la messagerie, les likes et les photos.
 * Seulement des ajouts : les membres et les annonces déjà en base ne changent pas.
 */
final class Version20261222180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Messagerie, likes, photos des membres et des annonces';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE annonce_like (annonce_id INT NOT NULL, user_id INT NOT NULL, INDEX IDX_96169C2D8805AB2F (annonce_id), INDEX IDX_96169C2DA76ED395 (user_id), PRIMARY KEY(annonce_id, user_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE message (id INT AUTO_INCREMENT NOT NULL, sender_id INT NOT NULL, recipient_id INT NOT NULL, annonce_id INT DEFAULT NULL, content LONGTEXT NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', read_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_B6BD307FF624B39D (sender_id), INDEX IDX_B6BD307FE92F8F78 (recipient_id), INDEX IDX_B6BD307F8805AB2F (annonce_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE annonce_like ADD CONSTRAINT FK_96169C2D8805AB2F FOREIGN KEY (annonce_id) REFERENCES annonce (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE annonce_like ADD CONSTRAINT FK_96169C2DA76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE message ADD CONSTRAINT FK_B6BD307FF624B39D FOREIGN KEY (sender_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE message ADD CONSTRAINT FK_B6BD307FE92F8F78 FOREIGN KEY (recipient_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE message ADD CONSTRAINT FK_B6BD307F8805AB2F FOREIGN KEY (annonce_id) REFERENCES annonce (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE annonce ADD photo VARCHAR(40) DEFAULT NULL');
        $this->addSql('ALTER TABLE user ADD photo VARCHAR(40) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE annonce_like');
        $this->addSql('DROP TABLE message');
        $this->addSql('ALTER TABLE annonce DROP photo');
        $this->addSql('ALTER TABLE user DROP photo');
    }
}
