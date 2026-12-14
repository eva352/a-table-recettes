<?php

namespace App\Form;

use App\Entity\Ingredient;
use App\Entity\Recipe;
use App\Entity\RecipeIngredient;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RecipeIngredientType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('quantity', NumberType::class, [
                'label' => 'Quantité',
                'required' => true,
                'input' => 'string',
                'scale' => 2,
                'invalid_message' => 'La quantité doit être numérique.',
            ])
            ->add('unit', null, [
                'label' => 'Unité (facultative)',
                'required' => false,
                'help' => 'Exemple : 1 pièce, 200 g, 2 cuillères à soupe.',
                'attr' => ['maxlength' => 20],
            ])
            ->add('recipe', EntityType::class, [
                'label' => 'Recette',
                'placeholder' => 'Choisir une option',
                'class' => Recipe::class,
                'choice_label' => 'title',
            ])
            ->add('ingredient', EntityType::class, [
                'label' => 'Ingrédient',
                'placeholder' => 'Choisir une option',
                'class' => Ingredient::class,
                'choice_label' => 'name',
            ])
        ;

        if (null !== $options['recipe']) {
            $builder->remove('recipe');
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => RecipeIngredient::class,
            'recipe' => null,
        ]);
        $resolver->setAllowedTypes('recipe', ['null', Recipe::class]);
    }
}
