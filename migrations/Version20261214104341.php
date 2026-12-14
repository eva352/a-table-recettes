<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261214104341 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute les photos facultatives des recettes et ingrédients et le temps de cuisson facultatif.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE ingredient ADD image_url VARCHAR(500) DEFAULT NULL');
        $this->addSql('ALTER TABLE recipe ADD cooking_time INT DEFAULT NULL, ADD image_url VARCHAR(500) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE ingredient DROP image_url');
        $this->addSql('ALTER TABLE recipe DROP cooking_time, DROP image_url');
    }
}
