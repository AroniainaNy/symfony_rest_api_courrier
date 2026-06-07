<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20241021052443 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE direction_courrier ADD direction_id INT NOT NULL, ADD courrier_id INT NOT NULL');
        $this->addSql('ALTER TABLE direction_courrier ADD CONSTRAINT FK_F561FFFAAF73D997 FOREIGN KEY (direction_id) REFERENCES direction (id)');
        $this->addSql('ALTER TABLE direction_courrier ADD CONSTRAINT FK_F561FFFA8BF41DC7 FOREIGN KEY (courrier_id) REFERENCES courrier (id)');
        $this->addSql('CREATE INDEX IDX_F561FFFAAF73D997 ON direction_courrier (direction_id)');
        $this->addSql('CREATE INDEX IDX_F561FFFA8BF41DC7 ON direction_courrier (courrier_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE direction_courrier DROP FOREIGN KEY FK_F561FFFAAF73D997');
        $this->addSql('ALTER TABLE direction_courrier DROP FOREIGN KEY FK_F561FFFA8BF41DC7');
        $this->addSql('DROP INDEX IDX_F561FFFAAF73D997 ON direction_courrier');
        $this->addSql('DROP INDEX IDX_F561FFFA8BF41DC7 ON direction_courrier');
        $this->addSql('ALTER TABLE direction_courrier DROP direction_id, DROP courrier_id');
    }
}
