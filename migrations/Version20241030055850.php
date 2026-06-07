<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20241030055850 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE courrier_sortant (id INT AUTO_INCREMENT NOT NULL, destinatire_id INT NOT NULL, user_id INT NOT NULL, reference_sortant VARCHAR(255) NOT NULL, objet VARCHAR(255) NOT NULL, contenu VARCHAR(255) NOT NULL, statut VARCHAR(255) NOT NULL, date_sortant DATETIME NOT NULL, INDEX IDX_7EFB3324CE1DB572 (destinatire_id), INDEX IDX_7EFB3324A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE courrier_sortant ADD CONSTRAINT FK_7EFB3324CE1DB572 FOREIGN KEY (destinatire_id) REFERENCES correspondant (id)');
        $this->addSql('ALTER TABLE courrier_sortant ADD CONSTRAINT FK_7EFB3324A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE courrier_sortant DROP FOREIGN KEY FK_7EFB3324CE1DB572');
        $this->addSql('ALTER TABLE courrier_sortant DROP FOREIGN KEY FK_7EFB3324A76ED395');
        $this->addSql('DROP TABLE courrier_sortant');
    }
}
