<?php

namespace App\Controller;

use App\Entity\ActiviteReservation;
use App\Entity\User;
use App\Repository\ActiviteReservationRepository;
use App\Security\Voter\ActiviteReservationVoter;
use App\Service\ActiviteBookingManager;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/mon-compte/activites')]
#[IsGranted('ROLE_USER')]
class AccountActiviteReservationController extends AbstractController
{
    #[Route('', name: 'app_account_activite_reservations', methods: ['GET'])]
    public function index(Request $request, ActiviteReservationRepository $reservations, PaginatorInterface $paginator): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        $status = $request->query->get('statut');
        $status = is_string($status) && isset(ActiviteReservation::STATUSES[$status]) ? $status : null;
        return $this->render('account/activite_reservations.html.twig', [
            'reservations' => $paginator->paginate(
                $reservations->forUserQuery($user, $status),
                $request->query->getInt('page', 1),
                8,
            ),
            'status' => $status,
        ]);
    }

    #[Route('/{reference}', name: 'app_account_activite_reservation_show', methods: ['GET'], requirements: ['reference' => 'ACT-[A-F0-9]{8}'])]
    public function show(#[MapEntity(mapping: ['reference' => 'reference'])] ActiviteReservation $reservation): Response
    {
        $this->denyAccessUnlessGranted(ActiviteReservationVoter::VIEW, $reservation);
        return $this->render('account/activite_reservation_show.html.twig', ['reservation' => $reservation]);
    }

    #[Route('/{reference}/annuler', name: 'app_account_activite_reservation_cancel', methods: ['POST'], requirements: ['reference' => 'ACT-[A-F0-9]{8}'])]
    public function cancel(
        #[MapEntity(mapping: ['reference' => 'reference'])] ActiviteReservation $reservation,
        Request $request,
        ActiviteBookingManager $bookingManager,
    ): Response {
        if (!$this->isCsrfTokenValid('cancel-activity-'.$reservation->getReference(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
        $this->denyAccessUnlessGranted(ActiviteReservationVoter::CANCEL, $reservation);
        try {
            $bookingManager->changeStatus($reservation, ActiviteReservation::STATUS_CANCELLED);
            $this->addFlash('info', sprintf('La réservation %s a été annulée.', $reservation->getReference()));
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }
        return $this->redirectToRoute('app_account_activite_reservation_show', ['reference' => $reservation->getReference()]);
    }
}
