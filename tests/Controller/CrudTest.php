<?php

namespace App\Tests\Controller;

use App\Entity\Category;
use App\Entity\Ingredient;
use App\Entity\Recipe;
use App\Entity\RecipeIngredient;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CrudTest extends WebTestCase
{
    private KernelBrowser $client;
    private int $userId;
    private int $categoryId;
    private int $recipeId;
    private array $paths;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        self::assertSame('pdo_sqlite', $manager->getConnection()->getParams()['driver']);
        self::assertSame(static::getContainer()->getParameter('kernel.project_dir').'/var/crud_test.db', $manager->getConnection()->getParams()['path']);
        $manager->getConfiguration()->setUseSchemaEditorApi(true);
        $metadata = $manager->getMetadataFactory()->getAllMetadata();
        $schema = new SchemaTool($manager);
        $schema->dropSchema($metadata);
        $schema->createSchema($metadata);

        $user = (new User())->setEmail('cuisine@example.test')->setPassword('unused');
        $other = (new User())->setEmail('autre@example.test')->setPassword('unused');
        $category = (new Category())->setName('Dessert');
        $ingredient = (new Ingredient())->setName('Farine');
        $recipe = (new Recipe())->setTitle('Crêpes maison')->setInstructions("Mélanger.\nCuire.")
            ->setPreptime(20)->setServings(4)->setCategory($category)->setAuthor($other);
        $item = (new RecipeIngredient())->setRecipe($recipe)->setIngredient($ingredient)->setQuantity('250.50')->setUnit('g');
        foreach ([$user, $other, $category, $ingredient, $recipe, $item] as $entity) {
            $manager->persist($entity);
        }
        $manager->flush();
        $this->userId = $user->getId();
        $this->categoryId = $category->getId();
        $this->recipeId = $recipe->getId();
        $this->paths = [
            '/recipe' => $recipe->getId(),
            '/category' => $category->getId(),
            '/ingredient' => $ingredient->getId(),
            '/recipe/ingredient' => $item->getId(),
        ];
        $manager->clear();
    }

    public function testPublicPagesAndHiddenWriteActions(): void
    {
        foreach ($this->paths as $path => $id) {
            foreach ([$path, $path.'/'.$id] as $url) {
                $this->client->request('GET', $url);
                self::assertResponseIsSuccessful();
                self::assertSelectorExists('.crud .card');
                self::assertSelectorNotExists('a[href$="/new"], a[href$="/edit"], form.delete-form');
            }
        }
        $this->client->request('GET', '/recipe/'.$this->recipeId);
        self::assertSelectorTextContains('.ingredient-list', '250,50 g — Farine');
        self::assertSelectorTextContains('h1', 'Crêpes maison');
    }

    public function testAnonymousWritesRequireLogin(): void
    {
        foreach ($this->paths as $path => $id) {
            foreach ([['GET', '/new'], ['POST', '/new'], ['GET', '/'.$id.'/edit'], ['POST', '/'.$id.'/edit'], ['POST', '/'.$id]] as [$method, $suffix]) {
                $this->client->request($method, $path.$suffix);
                self::assertResponseRedirects('/login');
            }
        }
    }

    public function testConnectedFormsAndAutomaticAuthor(): void
    {
        $this->login();
        foreach ($this->paths as $path => $id) {
            foreach (['/new', '/'.$id.'/edit'] as $suffix) {
                $this->client->request('GET', $path.$suffix);
                self::assertResponseIsSuccessful();
                self::assertSelectorExists('button');
            }
        }
        $crawler = $this->client->request('GET', '/recipe/new');
        self::assertSelectorNotExists('[name="recipe[author]"]');
        self::assertSelectorTextContains('select[name="recipe[category]"]', 'Dessert');
        $this->client->submit($crawler->selectButton('Enregistrer')->form([
            'recipe[title]' => 'Gâteau du jour',
            'recipe[instructions]' => 'Faire cuire.',
            'recipe[preptime]' => '30',
            'recipe[servings]' => '6',
            'recipe[category]' => $this->categoryId,
            'recipe[cookingTime]' => '25',
            'recipe[imageUrl]' => 'https://example.test/gateau.jpg',
        ]));
        self::assertResponseRedirects('/recipe', 303);
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        $recipe = $manager->getRepository(Recipe::class)->findOneBy(['title' => 'Gâteau du jour']);
        self::assertNotNull($recipe);
        self::assertSame($this->userId, $recipe->getAuthor()->getId());
        self::assertSame(25, $recipe->getCookingTime());
        self::assertSame('https://example.test/gateau.jpg', $recipe->getImageUrl());
    }

    public function testEditingPreservesAuthor(): void
    {
        $this->login();
        $crawler = $this->client->request('GET', '/recipe/'.$this->recipeId.'/edit');
        self::assertSelectorNotExists('[name="recipe[author]"]');
        $this->client->submit($crawler->selectButton('Enregistrer les modifications')->form(['recipe[title]' => 'Crêpes modifiées']));
        self::assertResponseRedirects('/recipe', 303);
        $recipe = static::getContainer()->get(EntityManagerInterface::class)->find(Recipe::class, $this->recipeId);
        self::assertSame('Crêpes modifiées', $recipe->getTitle());
        self::assertSame('autre@example.test', $recipe->getAuthor()->getEmail());
        self::assertNull($recipe->getCookingTime());
        self::assertNull($recipe->getImageUrl());
    }

    public function testForgedAuthorIsRejectedInFrench(): void
    {
        $this->login();
        $crawler = $this->client->request('GET', '/recipe/new');
        $values = $crawler->selectButton('Enregistrer')->form([
            'recipe[title]' => 'Recette falsifiée',
            'recipe[instructions]' => 'Cuire.',
            'recipe[preptime]' => '10',
            'recipe[servings]' => '2',
            'recipe[category]' => $this->categoryId,
        ])->getPhpValues();
        $values['recipe']['author'] = $this->userId;
        $this->client->request('POST', '/recipe/new', $values);
        self::assertResponseIsUnprocessable();
        self::assertSelectorTextContains('form', 'Ce formulaire ne doit pas contenir de champs supplémentaires.');
        self::assertNull(static::getContainer()->get(EntityManagerInterface::class)->getRepository(Recipe::class)->findOneBy(['title' => 'Recette falsifiée']));
    }

    public function testDeleteRequiresValidCsrfToken(): void
    {
        $this->login();
        $this->client->request('POST', '/recipe/ingredient/'.$this->paths['/recipe/ingredient'], ['_token' => 'invalid']);
        self::assertResponseRedirects('/recipe/'.$this->recipeId, 303);
        $crawler = $this->client->request('GET', '/recipe/ingredient/'.$this->paths['/recipe/ingredient']);
        self::assertResponseIsSuccessful();
        $this->client->submit($crawler->selectButton('Supprimer')->form());
        self::assertResponseRedirects('/recipe/'.$this->recipeId, 303);
        self::assertNull(static::getContainer()->get(EntityManagerInterface::class)->find(RecipeIngredient::class, $this->paths['/recipe/ingredient']));
    }

    public function testMissingPhotosAndCookingTimeOnPublicPages(): void
    {
        foreach (['/', '/recipe', '/recipe/'.$this->recipeId, '/ingredient', '/ingredient/'.$this->paths['/ingredient']] as $path) {
            $this->client->request('GET', $path);
            self::assertResponseIsSuccessful();
            self::assertSelectorExists('.food-photo-placeholder');
            self::assertSelectorNotExists('.food-photo img');
            self::assertSelectorCount(1, 'nav');
            self::assertSelectorNotExists('nav a[href="/recipe/ingredient"]');
            self::assertSelectorNotExists('.crud-nav');
            if (!str_starts_with($path, '/ingredient')) {
                self::assertSelectorTextContains('.recipe-times', 'Préparation : 20 min');
                self::assertSelectorTextNotContains('.recipe-times', 'Cuisson');
                self::assertSelectorTextNotContains('.recipe-times', 'Total');
            }
        }
    }

    public function testPhotosAndCookingTimesOnPublicPages(): void
    {
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        $manager->find(Recipe::class, $this->recipeId)->setCookingTime(15)->setImageUrl('https://example.test/crepes.jpg');
        $manager->find(Ingredient::class, $this->paths['/ingredient'])->setImageUrl('https://example.test/farine.jpg');
        $manager->flush();
        foreach (['/', '/recipe', '/recipe/'.$this->recipeId] as $path) {
            $this->client->request('GET', $path);
            self::assertResponseIsSuccessful();
            self::assertSelectorExists('.food-photo img[src="https://example.test/crepes.jpg"][alt="Crêpes maison"]');
            self::assertSelectorNotExists('.food-photo-placeholder');
            self::assertSelectorTextContains('.recipe-times', 'Préparation : 20 min');
            self::assertSelectorTextContains('.recipe-times', 'Cuisson : 15 min');
            self::assertSelectorTextContains('.recipe-times', 'Total : 35 min');
        }
        foreach (['/ingredient', '/ingredient/'.$this->paths['/ingredient']] as $path) {
            $this->client->request('GET', $path);
            self::assertResponseIsSuccessful();
            self::assertSelectorExists('.food-photo img[src="https://example.test/farine.jpg"][alt="Farine"]');
        }
    }

    public function testZeroCookingTimeIsDisplayed(): void
    {
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        $manager->find(Recipe::class, $this->recipeId)->setCookingTime(0);
        $manager->flush();
        $this->client->request('GET', '/recipe/'.$this->recipeId);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.recipe-times', 'Cuisson : 0 min');
        self::assertSelectorTextContains('.recipe-times', 'Total : 20 min');
    }

    public function testInvalidPhotoUrlsAreRejectedByBothForms(): void
    {
        $this->login();
        foreach ([['/recipe/'.$this->recipeId.'/edit', 'recipe'], ['/ingredient/'.$this->paths['/ingredient'].'/edit', 'ingredient']] as [$path, $formName]) {
            foreach (['pas-une-url', 'javascript:alert(1)', 'ftp://example.test/photo.jpg', 'https://example.test/'.str_repeat('a', 500)] as $url) {
                $crawler = $this->client->request('GET', $path);
                $form = $crawler->selectButton('Enregistrer les modifications')->form();
                $values = $form->getPhpValues();
                $values[$formName]['imageUrl'] = $url;
                $this->client->request('POST', $path, $values);
                self::assertResponseIsUnprocessable();
                self::assertSelectorTextContains('form', str_starts_with($url, 'https://') ? 'L’URL ne doit pas dépasser 500 caractères.' : 'Saisissez une URL de photo valide');
            }
        }
    }

    public function testIngredientPhotoCanBeSavedAndCleared(): void
    {
        $this->login();
        $path = '/ingredient/'.$this->paths['/ingredient'].'/edit';
        $crawler = $this->client->request('GET', $path);
        self::assertSelectorTextContains('label[for="ingredient_imageUrl"]', 'Photo (URL)');
        self::assertSelectorNotExists('[name="ingredient[imageUrl]"][required]');
        $this->client->submit($crawler->selectButton('Enregistrer les modifications')->form(['ingredient[imageUrl]' => 'https://example.test/farine.jpg']));
        self::assertResponseRedirects('/ingredient', 303);
        $ingredient = static::getContainer()->get(EntityManagerInterface::class)->find(Ingredient::class, $this->paths['/ingredient']);
        self::assertSame('https://example.test/farine.jpg', $ingredient->getImageUrl());
        $crawler = $this->client->request('GET', $path);
        $this->client->submit($crawler->selectButton('Enregistrer les modifications')->form(['ingredient[imageUrl]' => '']));
        self::assertResponseRedirects('/ingredient', 303);
        self::assertNull(static::getContainer()->get(EntityManagerInterface::class)->find(Ingredient::class, $this->paths['/ingredient'])->getImageUrl());
    }

    public function testIngredientIsAddedToTheCurrentRecipe(): void
    {
        $this->login();
        $crawler = $this->client->request('GET', '/recipe/'.$this->recipeId);
        $this->client->click($crawler->selectLink('Ajouter un ingrédient à cette recette')->link());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.form-card', 'Crêpes maison');
        self::assertSelectorNotExists('[name="recipe_ingredient[recipe]"]');
        $this->client->submit($this->client->getCrawler()->selectButton('Enregistrer')->form([
            'recipe_ingredient[quantity]' => '125',
            'recipe_ingredient[unit]' => 'g',
            'recipe_ingredient[ingredient]' => $this->paths['/ingredient'],
        ]));
        self::assertResponseRedirects('/recipe/'.$this->recipeId, 303);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.ingredient-list', '125 g — Farine');
        $this->client->request('GET', '/recipe/ingredient/new?recipe=999999');
        self::assertResponseStatusCodeSame(404);
    }

    public function testRecipeOptionalFieldsCanBeClearedAndCookingTimeCannotBeNegative(): void
    {
        $this->login();
        $path = '/recipe/'.$this->recipeId.'/edit';
        $crawler = $this->client->request('GET', $path);
        self::assertSelectorNotExists('[name="recipe[cookingTime]"][required], [name="recipe[imageUrl]"][required]');
        $values = $crawler->selectButton('Enregistrer les modifications')->form()->getPhpValues();
        $values['recipe']['cookingTime'] = '-1';
        $this->client->request('POST', $path, $values);
        self::assertResponseIsUnprocessable();
        self::assertSelectorTextContains('form', 'Le temps de cuisson doit être positif ou nul.');
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        $manager->clear();
        $manager->find(Recipe::class, $this->recipeId)->setCookingTime(10)->setImageUrl('https://example.test/photo.jpg');
        $manager->flush();
        $crawler = $this->client->request('GET', $path);
        $this->client->submit($crawler->selectButton('Enregistrer les modifications')->form(['recipe[cookingTime]' => '', 'recipe[imageUrl]' => '']));
        self::assertResponseRedirects('/recipe', 303);
        $recipe = static::getContainer()->get(EntityManagerInterface::class)->find(Recipe::class, $this->recipeId);
        self::assertNull($recipe->getCookingTime());
        self::assertNull($recipe->getImageUrl());
    }

    public function testRecipeIngredientCanBeCreatedWithoutUnitAndEditedFromRecipe(): void
    {
        $this->login();
        $crawler = $this->client->request('GET', '/recipe/ingredient/new?recipe='.$this->recipeId);
        self::assertSelectorExists('[name="recipe_ingredient[quantity]"][required]');
        self::assertSelectorNotExists('[name="recipe_ingredient[unit]"][required]');
        self::assertSelectorTextContains('form', 'Exemple : 1 pièce, 200 g, 2 cuillères à soupe.');
        $this->client->submit($crawler->selectButton('Enregistrer')->form([
            'recipe_ingredient[quantity]' => '1',
            'recipe_ingredient[unit]' => '',
            'recipe_ingredient[ingredient]' => $this->paths['/ingredient'],
        ]));
        self::assertResponseRedirects('/recipe/'.$this->recipeId, 303);
        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('.ingredient-description', '250,50 g — Farine');
        self::assertSame('1 — Farine', $crawler->filter('.ingredient-description')->last()->text());
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        $item = $manager->getRepository(RecipeIngredient::class)->findOneBy(['quantity' => '1.00']);
        self::assertNotNull($item);
        self::assertNull($item->getUnit());
        $itemId = $item->getId();
        $this->client->click($crawler->filter('.ingredient-list li')->last()->selectLink('Modifier')->link());
        self::assertRequestAttributeValueSame('_route', 'app_recipe_ingredient_edit');
        self::assertSelectorNotExists('[name="recipe_ingredient[recipe]"]');
        $this->client->submit($this->client->getCrawler()->selectButton('Enregistrer les modifications')->form([
            'recipe_ingredient[quantity]' => '2,5',
            'recipe_ingredient[unit]' => 'cuillère à soupe',
        ]));
        self::assertResponseRedirects('/recipe/'.$this->recipeId, 303);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.ingredient-list', '2,50 cuillère à soupe — Farine');
        $crawler = $this->client->request('GET', '/recipe/ingredient/'.$itemId.'/edit');
        $this->client->submit($crawler->selectButton('Enregistrer les modifications')->form(['recipe_ingredient[unit]' => '   ']));
        self::assertResponseRedirects('/recipe/'.$this->recipeId, 303);
        self::assertNull(static::getContainer()->get(EntityManagerInterface::class)->find(RecipeIngredient::class, $itemId)->getUnit());
        $crawler = $this->client->followRedirect();
        self::assertSame('2,50 — Farine', $crawler->filter('.ingredient-description')->last()->text());
    }

    public function testRecipeIngredientQuantityIsRequiredAndNumeric(): void
    {
        $this->login();
        foreach (['/recipe/ingredient/new?recipe='.$this->recipeId, '/recipe/ingredient/'.$this->paths['/recipe/ingredient'].'/edit'] as $path) {
            foreach (['', 'du texte'] as $quantity) {
                $crawler = $this->client->request('GET', $path);
                $values = $crawler->filter('form')->first()->form()->getPhpValues();
                $values['recipe_ingredient']['quantity'] = $quantity;
                $values['recipe_ingredient']['unit'] = '';
                $values['recipe_ingredient']['ingredient'] = $this->paths['/ingredient'];
                $this->client->request('POST', $path, $values);
                self::assertResponseIsUnprocessable();
                self::assertSelectorTextContains('form', '' === $quantity ? 'Saisissez une quantité.' : 'La quantité doit être numérique.');
            }
        }
    }

    public function testDeletingLineFromRecipePreservesGlobalIngredientAndOtherRecipe(): void
    {
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        $ingredient = $manager->find(Ingredient::class, $this->paths['/ingredient']);
        $otherRecipe = (new Recipe())->setTitle('Autre recette')->setInstructions('Cuire.')->setPreptime(10)->setServings(2)
            ->setCategory($manager->find(Category::class, $this->categoryId))->setAuthor($manager->find(User::class, $this->userId));
        $otherLine = (new RecipeIngredient())->setRecipe($otherRecipe)->setIngredient($ingredient)->setQuantity('10')->setUnit(null);
        $manager->persist($otherRecipe);
        $manager->persist($otherLine);
        $manager->flush();
        $otherLineId = $otherLine->getId();
        $manager->clear();
        $this->login();
        $crawler = $this->client->request('GET', '/recipe/'.$this->recipeId);
        $formNode = $crawler->filter('.ingredient-list form');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.ingredient-list form');
        self::assertSame('/recipe/ingredient/'.$this->paths['/recipe/ingredient'], $formNode->attr('action'));
        self::assertStringContainsString('confirm(', $formNode->attr('onsubmit'));
        self::assertSelectorExists('.ingredient-list a[href="/recipe/ingredient/'.$this->paths['/recipe/ingredient'].'/edit"]');
        $this->client->submit($formNode->selectButton('Supprimer')->form());
        self::assertResponseRedirects('/recipe/'.$this->recipeId, 303);
        $this->client->followRedirect();
        self::assertSelectorNotExists('.ingredient-description');
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        self::assertNull($manager->find(RecipeIngredient::class, $this->paths['/recipe/ingredient']));
        self::assertNotNull($manager->find(Ingredient::class, $this->paths['/ingredient']));
        self::assertNotNull($manager->find(RecipeIngredient::class, $otherLineId));
        self::assertNotNull($manager->find(Recipe::class, $this->recipeId));
    }

    public function testRegistrationWithExistingEmailDisplaysErrorBelowEmailField(): void
    {
        $crawler = $this->client->request('GET', '/register');
        self::assertResponseIsSuccessful();
        $this->client->submit($crawler->selectButton('Register')->form([
            'registration_form[email]' => 'cuisine@example.test',
            'registration_form[plainPassword]' => 'Recettes123!',
            'registration_form[agreeTerms]' => '1',
        ]));

        self::assertResponseIsUnprocessable();
        self::assertRequestAttributeValueSame('_route', 'app_register');
        self::assertSelectorExists('form[method="post"]');
        self::assertSelectorTextSame('.registration-email input + ul > li', 'Cette adresse e-mail est déjà utilisée.');
        self::assertInputValueSame('registration_form[email]', 'cuisine@example.test');
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        self::assertSame(2, $manager->getRepository(User::class)->count([]));
        $user = $manager->find(User::class, $this->userId);
        self::assertSame('cuisine@example.test', $user->getEmail());
        self::assertSame('unused', $user->getPassword());
    }

    public function testRegistrationWithNewEmailStillCreatesAccount(): void
    {
        $crawler = $this->client->request('GET', '/register');
        $this->client->submit($crawler->selectButton('Register')->form([
            'registration_form[email]' => 'nouveau@example.test',
            'registration_form[plainPassword]' => 'Recettes123!',
            'registration_form[agreeTerms]' => '1',
        ]));

        self::assertResponseRedirects('/recipe');
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        self::assertSame(3, $manager->getRepository(User::class)->count([]));
        $user = $manager->getRepository(User::class)->findOneBy(['email' => 'nouveau@example.test']);
        self::assertNotNull($user);
        self::assertTrue(password_verify('Recettes123!', $user->getPassword()));
    }

    private function login(): void
    {
        $this->client->loginUser(static::getContainer()->get(EntityManagerInterface::class)->find(User::class, $this->userId));
    }
}
