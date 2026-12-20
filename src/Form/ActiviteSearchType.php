<?php

namespace App\Form;

use App\Entity\ActiviteCategorie;
use App\Repository\ActiviteCategorieRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\SearchType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class ActiviteSearchType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('q', SearchType::class, [
                'label' => 'Nom',
                'required' => false,
                'attr' => ['maxlength' => 60],
                'constraints' => [new Assert\Length(max: 60)],
            ])
            ->add('category', EntityType::class, [
                'class' => ActiviteCategorie::class,
                'label' => 'Catégorie',
                'placeholder' => 'Toutes',
                'required' => false,
                'query_builder' => fn (ActiviteCategorieRepository $r) => $r->createQueryBuilder('c')
                    ->andWhere('c.isActive = true')->orderBy('c.name', 'ASC'),
            ])
            ->add('minPrice', NumberType::class, [
                'label' => 'Prix min.',
                'required' => false,
                'scale' => 2,
                'constraints' => [new Assert\PositiveOrZero(), new Assert\LessThan(100000)],
            ])
            ->add('maxPrice', NumberType::class, [
                'label' => 'Prix max.',
                'required' => false,
                'scale' => 2,
                'constraints' => [new Assert\PositiveOrZero(), new Assert\LessThan(100000)],
            ])
            ->add('location', TextType::class, [
                'label' => 'Lieu',
                'required' => false,
                'attr' => ['maxlength' => 120],
                'constraints' => [new Assert\Length(max: 120)],
            ])
            ->add('availability', ChoiceType::class, [
                'label' => 'Disponibilité',
                'placeholder' => 'Toutes',
                'required' => false,
                'choices' => ['Disponible' => '1', 'Indisponible' => '0'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['method' => 'GET', 'csrf_protection' => false]);
    }
}
