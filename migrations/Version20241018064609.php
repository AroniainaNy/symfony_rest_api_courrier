<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20241018064609 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE courrier ADD correspondant_id INT NOT NULL');
        $this->addSql('ALTER TABLE courrier ADD CONSTRAINT FK_BEF47CAABBE04A3B FOREIGN KEY (correspondant_id) REFERENCES correspondant (id)');
        $this->addSql('CREATE INDEX IDX_BEF47CAABBE04A3B ON courrier (correspondant_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE courrier DROP FOREIGN KEY FK_BEF47CAABBE04A3B');
        $this->addSql('DROP INDEX IDX_BEF47CAABBE04A3B ON courrier');
        $this->addSql('ALTER TABLE courrier DROP correspondant_id');
    }
}
