# À Table ! — Site de partage de recettes

À Table ! est un projet pédagogique réalisé avec **Symfony 8.1**, **Doctrine ORM** et **Twig**. Il permet de consulter et de partager des recettes de cuisine dans une interface en français.

Les utilisateurs inscrits et connectés peuvent consulter, créer, modifier et supprimer des recettes. La consultation des recettes est également accessible aux visiteurs sans compte.

Une recette possède un titre, des instructions, une catégorie, un auteur, un temps de préparation, un temps de cuisson facultatif, un nombre de portions, une image facultative et une liste d’ingrédients avec leurs quantités et leurs unités. L’auteur est automatiquement l’utilisateur connecté lors de la création. Le temps total est affiché lorsque le temps de cuisson est renseigné.

## Fonctionnalités

- Inscription, connexion et déconnexion.
- CRUD des recettes, des catégories et des ingrédients : création, consultation, modification et suppression.
- Ajout, modification et suppression des ingrédients d’une recette depuis son détail.
- Quantité obligatoire et numérique, unité facultative : par exemple, `1 pièce`, `200 g` ou `2 cuillères à soupe`.
- Suppression d’une ligne d’ingrédient de recette sans supprimer l’ingrédient du catalogue.
- Images facultatives des recettes et des ingrédients, enregistrées sous forme d’URLs externes, avec un bloc visuel de remplacement lorsqu’aucune image n’est renseignée.
- Données de démonstration fournies par Doctrine Fixtures.
- Actions de création, modification et suppression réservées aux utilisateurs connectés.

## Modèle de données

Le domaine des recettes repose sur cinq entités :

| Entité | Rôle |
| --- | --- |
| `User` | Compte utilisateur et auteur des recettes. |
| `Recipe` | Recette, instructions, temps, portions, photo, catégorie et auteur. |
| `Category` | Catégorie regroupant plusieurs recettes. |
| `Ingredient` | Ingrédient du catalogue, réutilisable dans plusieurs recettes. |
| `RecipeIngredient` | Liaison entre une recette et un ingrédient, portant la quantité et l’unité facultative. |

Une recette peut contenir plusieurs ingrédients et un même ingrédient peut être utilisé dans plusieurs recettes. La quantité et l’unité dépendent de la recette.

Le [diagramme des entités](docs/diagramme-entites.md) présente les attributs, les clés et les relations en Mermaid.

## Installation locale

### Prérequis

- **PHP 8.4 ou supérieur** pour l’application ; **PHP 8.4.1 minimum** pour la version de PHPUnit actuellement installée.
- **Composer**, pour installer les dépendances PHP.
- **Symfony CLI**, pour démarrer le serveur local.
- **MySQL ou MariaDB**, avec le pilote PHP `pdo_mysql` activé.
- **MAMP**, pour disposer du serveur de base de données local ; démarrer le service MySQL avant les commandes Doctrine.
- Pour les tests : le pilote PHP `pdo_sqlite` et les extensions requises par PHPUnit, notamment DOM, XMLWriter et Mbstring.

Les dépendances et contraintes de versions figurent dans [composer.json](composer.json). Utiliser un PHP compatible pour Composer, la console Symfony et le serveur local.

### 1. Installer les dépendances

Depuis la racine du projet :

```bash
composer install
```

### 2. Configurer la base de données

Copier le fichier [.env](.env) vers `.env.local`, puis adapter `DATABASE_URL`. Si `.env.local` existe déjà, le modifier sans l’écraser.

Exemple de copie sous PowerShell, uniquement si `.env.local` n’existe pas :

```powershell
Copy-Item .env .env.local
```

Exemple de configuration pour MySQL :

```dotenv
DATABASE_URL="mysql://root:root@127.0.0.1:3306/symfony_movies?serverVersion=8.0&charset=utf8mb4"
```

Le nom `symfony_movies` est celui utilisé par le projet. Adapter les identifiants, le port et `serverVersion` à la configuration de MAMP et au serveur réellement utilisé. Pour MariaDB, renseigner sa version effective au lieu de conserver la valeur MySQL de cet exemple.

Le fichier `.env.local` contient la configuration propre à la machine et est ignoré par Git.

### 3. Créer la base et appliquer les migrations

Pour une nouvelle installation :

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
```

Si la base existe déjà, passer la commande de création et appliquer uniquement les migrations en attente. Les migrations du projet sont conservées dans [migrations/](migrations/).

### 4. Charger les données de démonstration, si nécessaire

**Attention : `doctrine:fixtures:load` vide les données existantes, puis recrée les données de démonstration. Les recettes ajoutées manuellement seraient supprimées. Exécuter cette commande uniquement sur une base de démonstration dont les données peuvent être remplacées.**

```bash
php bin/console doctrine:fixtures:load
```

Les données sont définies dans [AppFixtures.php](src/DataFixtures/AppFixtures.php) : un compte utilisateur, trois catégories, huit ingrédients et trois recettes — Moussaka maison, Crêpes faciles et Fondant au chocolat.

### 5. Démarrer l’application

```bash
symfony serve
```

Ouvrir l’adresse affichée par Symfony CLI. L’accueil se trouve à `/`, l’inscription à `/register` et la connexion à `/login`.

## Compte de démonstration

Le compte suivant est créé lors du chargement de [AppFixtures.php](src/DataFixtures/AppFixtures.php) :

| Champ | Valeur |
| --- | --- |
| Adresse électronique | `eva@atable.test` |
| Mot de passe | `recettes123` |

Ces identifiants sont destinés à la démonstration locale. Sans chargement des fixtures, un compte peut être créé depuis `/register`.

## Qualité et vérifications

Le projet contient :

- Des migrations Doctrine pour suivre les évolutions du schéma.
- Des fixtures pour préparer un jeu de démonstration.
- Des [formulaires Symfony](src/Form/) et des contraintes de validation, notamment pour les URLs des photos et les quantités.
- Un contrôle d’accès aux actions d’écriture et une protection CSRF des formulaires de suppression.
- Des [tests fonctionnels](tests/Controller/CrudTest.php) portant notamment sur les accès, l’attribution de l’auteur, les formulaires, l’affichage et la gestion des ingrédients d’une recette.

Les commandes suivantes sont disponibles dans le projet et peuvent être lancées depuis sa racine :

```bash
php bin/console about
php bin/console debug:router
php bin/console lint:twig templates/
php bin/console lint:yaml config/
php bin/console lint:container
php bin/console doctrine:schema:validate
php bin/console doctrine:migrations:status
php bin/phpunit
```

La configuration [phpunit.dist.xml](phpunit.dist.xml) utilise l’environnement `test` et une base SQLite dédiée, `var/crud_test.db`. Les tests réinitialisent cette base de test ; ils ne doivent pas être configurés pour utiliser la base contenant les recettes personnelles.

Cette liste décrit les vérifications à effectuer, sans constituer un compte rendu de leur exécution.
