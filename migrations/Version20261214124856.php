<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261214124856 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Rend facultative l’unité des ingrédients de recettes sans modifier les valeurs existantes.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE recipe_ingredient CHANGE unit unit VARCHAR(20) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            (int) $this->connection->fetchOne('SELECT COUNT(*) FROM recipe_ingredient WHERE unit IS NULL') > 0,
            'Retour impossible : certaines lignes ont une unité vide. Renseignez-les avant de rétablir NOT NULL.',
        );
        $this->addSql('ALTER TABLE recipe_ingredient CHANGE unit unit VARCHAR(20) NOT NULL');
    }
}
