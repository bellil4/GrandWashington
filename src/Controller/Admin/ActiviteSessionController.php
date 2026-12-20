<?php

namespace App\Controller\Admin;

use App\Entity\Activite;
use App\Entity\ActiviteSession;
use App\Form\Admin\ActiviteSessionType;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/activites/{activity}/seances', requirements: ['activity' => '\d+'])]
class ActiviteSessionController extends AbstractAdminController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route('/nouvelle', name: 'admin_activite_session_new', methods: ['GET', 'POST'])]
    public function new(Request $request, Activite $activity): Response
    {
        $session = (new ActiviteSession())
            ->setActivity($activity)
            ->setStartsAt(new \DateTimeImmutable('tomorrow 10:00'))
            ->setEndsAt((new \DateTimeImmutable('tomorrow 10:00'))->modify('+'.$activity->getDurationMinutes().' minutes'))
            ->setCapacity($activity->getCapacity());
        return $this->handleForm($request, $activity, $session, true);
    }

    #[Route('/{id}/modifier', name: 'admin_activite_session_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(Request $request, Activite $activity, ActiviteSession $session): Response
    {
        if ($session->getActivity()?->getId() !== $activity->getId()) {
            throw $this->createNotFoundException();
        }
        return $this->handleForm($request, $activity, $session, false);
    }

    #[Route('/{id}/supprimer', name: 'admin_activite_session_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, Activite $activity, ActiviteSession $session): Response
    {
        if ($session->getActivity()?->getId() !== $activity->getId()) {
            throw $this->createNotFoundException();
        }
        $this->denyUnlessValidToken($request, 'activity-session-delete'.$session->getId());
        if ($session->getReservations()->count() > 0) {
            $this->addFlash('warning', 'Cette séance possède des réservations et ne peut pas être supprimée.');
        } else {
            $this->em->remove($session);
            $this->em->flush();
            $this->addFlash('success', 'Séance supprimée.');
        }
        return $this->redirectToRoute('admin_activite_show', ['id' => $activity->getId()]);
    }

    private function handleForm(Request $request, Activite $activity, ActiviteSession $session, bool $isNew): Response
    {
        $form = $this->createForm(ActiviteSessionType::class, $session);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($session->getCapacity() < $session->getReservedParticipants()) {
                $form->get('capacity')->addError(new FormError('La capacité ne peut pas être inférieure au nombre de participants déjà réservés.'));
            } else {
                try {
                    $this->em->getConnection()->transactional(function () use ($session, $isNew): void {
                        if (!$isNew) {
                            $this->em->getConnection()->executeStatement(
                                'UPDATE activite_session SET capacity = :new_capacity WHERE id = :id AND :requested_capacity >= reserved_participants',
                                [
                                    'new_capacity' => $session->getCapacity(),
                                    'requested_capacity' => $session->getCapacity(),
                                    'id' => $session->getId(),
                                ],
                                [
                                    'new_capacity' => ParameterType::INTEGER,
                                    'requested_capacity' => ParameterType::INTEGER,
                                    'id' => ParameterType::INTEGER,
                                ],
                            );
                            $state = $this->em->getConnection()->fetchAssociative(
                                'SELECT capacity, reserved_participants FROM activite_session WHERE id = :id',
                                ['id' => $session->getId()],
                                ['id' => ParameterType::INTEGER],
                            );
                            if (!$state
                                || (int) $state['capacity'] !== $session->getCapacity()
                                || (int) $state['reserved_participants'] > $session->getCapacity()) {
                                throw new \DomainException('La capacité ne peut pas être inférieure au nombre de participants déjà réservés.');
                            }
                        }
                        $this->em->persist($session);
                        $this->em->flush();
                    });
                    $this->addFlash('success', $isNew ? 'Séance créée.' : 'Séance mise à jour.');
                    return $this->redirectToRoute('admin_activite_show', ['id' => $activity->getId()]);
                } catch (\DomainException $e) {
                    $form->get('capacity')->addError(new FormError($e->getMessage()));
                }
            }
        }

        return $this->render('admin/crud/form.html.twig', [
            'form' => $form,
            'title' => $isNew ? 'Nouvelle séance — '.$activity->getName() : 'Modifier la séance — '.$activity->getName(),
            'subtitle' => 'La capacité ne peut pas passer sous le nombre de places déjà réservées.',
            'back_path' => $this->generateUrl('admin_activite_show', ['id' => $activity->getId()]),
        ], $this->formStatus($form));
    }
}
