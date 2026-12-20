<?php

namespace App\Form\Admin;

use App\Entity\Activite;
use App\Entity\ActiviteCategorie;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class ActiviteType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Nom de l’activité'])
            ->add('category', EntityType::class, [
                'class' => ActiviteCategorie::class,
                'label' => 'Catégorie',
                'placeholder' => 'Choisir...',
                'choice_label' => 'name',
            ])
            ->add('shortDescription', TextType::class, ['label' => 'Accroche'])
            ->add('description', TextareaType::class, ['label' => 'Description complète', 'attr' => ['rows' => 6]])
            ->add('price', MoneyType::class, ['label' => 'Prix / personne', 'currency' => 'TND', 'scale' => 2])
            ->add('durationMinutes', IntegerType::class, ['label' => 'Durée (minutes)', 'attr' => ['min' => 5, 'max' => 1440]])
            ->add('location', TextType::class, ['label' => 'Lieu'])
            ->add('capacity', IntegerType::class, ['label' => 'Capacité par défaut / séance', 'attr' => ['min' => 1, 'max' => 500]])
            ->add('imageFile', FileType::class, [
                'label' => 'Image',
                'mapped' => false,
                'required' => false,
                'help' => 'JPG, PNG ou WEBP — 3 Mo maximum.',
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp', 'data-preview' => 'activity-preview'],
                'constraints' => [new Assert\Image(
                    maxSize: '3M',
                    mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                    mimeTypesMessage: 'Formats acceptés : JPG, PNG, WEBP.',
                    maxWidth: 6000,
                    maxHeight: 6000,
                )],
            ])
            ->add('isAvailable', CheckboxType::class, ['label' => 'Disponible à la réservation', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Activite::class]);
    }
}
