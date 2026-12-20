<?php

namespace App\Controller\Admin;

use App\Entity\ActiviteReservation;
use App\Repository\ActiviteReservationRepository;
use App\Service\ActiviteBookingManager;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/reservations-activites')]
class ActiviteReservationController extends AbstractAdminController
{
    public function __construct(
        private readonly ActiviteReservationRepository $reservations,
        private readonly ActiviteBookingManager $bookingManager,
    ) {
    }

    #[Route('', name: 'admin_activite_reservation_index', methods: ['GET'])]
    public function index(Request $request, PaginatorInterface $paginator): Response
    {
        $filters = $this->filters($request);
        return $this->render('admin/activite_reservation/index.html.twig', [
            'reservations' => $paginator->paginate(
                $this->reservations->adminQuery(...array_values($filters)),
                $request->query->getInt('page', 1),
                15,
            ),
            'filters' => $filters,
            'counts' => $this->reservations->countByStatus(),
        ]);
    }

    #[Route('/{id}', name: 'admin_activite_reservation_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(ActiviteReservation $reservation): Response
    {
        return $this->render('admin/activite_reservation/show.html.twig', ['reservation' => $reservation]);
    }

    #[Route('/{id}/statut', name: 'admin_activite_reservation_status', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function status(Request $request, ActiviteReservation $reservation): Response
    {
        $this->denyUnlessValidToken($request, 'activity-booking-status'.$reservation->getId());
        $status = (string) $request->getPayload()->get('status');
        try {
            $this->bookingManager->changeStatus($reservation, $status);
            $this->addFlash('success', sprintf('%s → %s', $reservation->getReference(), $reservation->getStatusLabel()));
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }
        return $this->redirectToRoute(
            $request->getPayload()->get('from') === 'show' ? 'admin_activite_reservation_show' : 'admin_activite_reservation_index',
            $request->getPayload()->get('from') === 'show' ? ['id' => $reservation->getId()] : [],
        );
    }

    /** @return array{q: ?string, status: ?string, from: ?string, to: ?string} */
    private function filters(Request $request): array
    {
        $str = fn (string $key) => ($value = trim((string) $request->query->get($key))) !== '' ? mb_substr($value, 0, 60) : null;
        return ['q' => $str('q'), 'status' => $str('status'), 'from' => $str('from'), 'to' => $str('to')];
    }
}
