<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Ingredient;
use App\Entity\Recipe;
use App\Entity\RecipeIngredient;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $categories = [];

        foreach (['Petit-déjeuner', 'Plat', 'Dessert'] as $name) {
            $category = new Category();
            $category->setName($name);

            $categories[$name] = $category;
            $manager->persist($category);
        }

        $ingredients = [];

        foreach ([
            'Aubergine' => 'Aubergine',
            'Viande hachée' => 'Minced Beef',
            'Tomate' => 'Tomato',
            'Pomme de terre' => 'Potatoes',
            'Farine' => 'Flour',
            'Œuf' => 'Egg',
            'Lait' => 'Milk',
            'Chocolat noir' => 'Dark Chocolate',
        ] as $name => $imageName) {
            $ingredient = new Ingredient();
            $ingredient->setName($name);
            $ingredient->setImageUrl('https://www.themealdb.com/images/ingredients/'.rawurlencode($imageName).'.png');

            $ingredients[$name] = $ingredient;
            $manager->persist($ingredient);
        }

        $user = new User();
        $user->setEmail('eva@atable.test');
        $user->setPassword(
            $this->passwordHasher->hashPassword($user, 'recettes123')
        );
        $manager->persist($user);

        $recipes = [
            [
                'title' => 'Moussaka maison',
                'category' => 'Plat',
                'instructions' => 'Cuire les aubergines et les pommes de terre. Préparer la viande à la tomate, monter le plat puis enfourner.',
                'preptime' => 45,
                'cookingTime' => 40,
                'imageUrl' => 'https://images.unsplash.com/photo-1574894709920-11b28e7367e3?auto=format&fit=crop&w=1000&q=80',
                'servings' => 4,
                'ingredients' => [
                    ['Aubergine', '2', 'pièces'],
                    ['Viande hachée', '600', 'g'],
                    ['Tomate', '4', 'pièces'],
                    ['Pomme de terre', '4', 'pièces'],
                ],
            ],
            [
                'title' => 'Crêpes faciles',
                'category' => 'Petit-déjeuner',
                'instructions' => 'Mélanger la farine, les œufs et le lait. Laisser reposer puis cuire les crêpes dans une poêle chaude.',
                'preptime' => 20,
                'cookingTime' => 15,
                'imageUrl' => 'https://images.unsplash.com/photo-1519676867240-f03562e64548?auto=format&fit=crop&w=1000&q=80',
                'servings' => 4,
                'ingredients' => [
                    ['Farine', '250', 'g'],
                    ['Œuf', '3', 'pièces'],
                    ['Lait', '500', 'ml'],
                ],
            ],
            [
                'title' => 'Fondant au chocolat',
                'category' => 'Dessert',
                'instructions' => 'Faire fondre le chocolat, mélanger avec les œufs et la farine, puis cuire quelques minutes au four.',
                'preptime' => 30,
                'cookingTime' => 12,
                'imageUrl' => 'https://images.unsplash.com/photo-1578985545062-69928b1d9587?auto=format&fit=crop&w=1000&q=80',
                'servings' => 6,
                'ingredients' => [
                    ['Chocolat noir', '200', 'g'],
                    ['Œuf', '4', 'pièces'],
                    ['Farine', '60', 'g'],
                ],
            ],
        ];

        foreach ($recipes as $data) {
            $recipe = new Recipe();
            $recipe->setTitle($data['title']);
            $recipe->setCategory($categories[$data['category']]);
            $recipe->setInstructions($data['instructions']);
            $recipe->setPreptime($data['preptime']);
            $recipe->setCookingTime($data['cookingTime']);
            $recipe->setImageUrl($data['imageUrl']);
            $recipe->setServings($data['servings']);
            $recipe->setAuthor($user);

            $manager->persist($recipe);

            foreach ($data['ingredients'] as [$ingredientName, $quantity, $unit]) {
                $recipeIngredient = new RecipeIngredient();
                $recipeIngredient->setRecipe($recipe);
                $recipeIngredient->setIngredient($ingredients[$ingredientName]);
                $recipeIngredient->setQuantity($quantity);
                $recipeIngredient->setUnit($unit);

                $manager->persist($recipeIngredient);
            }
        }

        $manager->flush();
    }
}
