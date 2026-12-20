<?php

namespace App\Form;

use App\Entity\Activite;
use App\Entity\ActiviteSession;
use App\Repository\ActiviteSessionRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class ActiviteBookingType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var Activite $activity */
        $activity = $options['activity'];
        $builder
            ->add('session', EntityType::class, [
                'class' => ActiviteSession::class,
                'label' => 'Séance',
                'placeholder' => 'Choisir une date et un horaire...',
                'query_builder' => fn (ActiviteSessionRepository $r) => $r->createQueryBuilder('s')
                    ->andWhere('s.activity = :activity')
                    ->andWhere('s.startsAt > :now')
                    ->andWhere('s.isAvailable = true')
                    ->andWhere('s.reservedParticipants < s.capacity')
                    ->setParameter('activity', $activity)
                    ->setParameter('now', new \DateTimeImmutable())
                    ->orderBy('s.startsAt', 'ASC'),
                'choice_label' => fn (ActiviteSession $s) => sprintf(
                    '%s — %d place(s) restante(s)',
                    $s->getStartsAt()?->format('d/m/Y à H:i'),
                    $s->getRemainingCapacity(),
                ),
            ])
            ->add('participants', IntegerType::class, [
                'label' => 'Participants',
                'data' => 1,
                'attr' => ['min' => 1, 'max' => 500],
                'constraints' => [new Assert\Range(min: 1, max: 500)],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => null]);
        $resolver->setRequired('activity');
        $resolver->setAllowedTypes('activity', Activite::class);
    }
}
