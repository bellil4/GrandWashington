<?php

namespace App\Form\Admin;

use App\Entity\ActiviteSession;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ActiviteSessionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('startsAt', DateTimeType::class, ['label' => 'Début', 'widget' => 'single_text', 'input' => 'datetime_immutable'])
            ->add('endsAt', DateTimeType::class, ['label' => 'Fin', 'widget' => 'single_text', 'input' => 'datetime_immutable'])
            ->add('capacity', IntegerType::class, ['label' => 'Capacité', 'attr' => ['min' => 1, 'max' => 500]])
            ->add('isAvailable', CheckboxType::class, ['label' => 'Séance ouverte aux réservations', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => ActiviteSession::class]);
    }
}
