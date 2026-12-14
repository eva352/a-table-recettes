<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Recipe;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RecipeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', null, ['label' => 'Titre'])
            ->add('instructions', null, ['label' => 'Préparation'])
            ->add('preptime', null, ['label' => 'Temps de préparation (minutes)'])
            ->add('cookingTime', IntegerType::class, [
                'label' => 'Temps de cuisson (minutes)',
                'required' => false,
                'attr' => ['min' => 0],
            ])
            ->add('imageUrl', UrlType::class, [
                'label' => 'Photo (URL)',
                'required' => false,
                'default_protocol' => null,
                'attr' => ['maxlength' => 500, 'placeholder' => 'https://…'],
                'help' => 'Facultatif : lien vers une photo en http ou https.',
            ])
            ->add('servings', null, ['label' => 'Nombre de portions'])
            ->add('category', EntityType::class, [
                'label' => 'Catégorie',
                'placeholder' => 'Choisir une option',
                'class' => Category::class,
                'choice_label' => 'name',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Recipe::class,
        ]);
    }
}
