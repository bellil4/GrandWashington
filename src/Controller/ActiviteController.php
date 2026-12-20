<?php

namespace App\Controller;

use App\Entity\Activite;
use App\Entity\User;
use App\Form\ActiviteBookingType;
use App\Form\ActiviteSearchType;
use App\Repository\ActiviteRepository;
use App\Repository\ActiviteSessionRepository;
use App\Service\ActiviteBookingManager;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/activites')]
class ActiviteController extends AbstractController
{
    #[Route('', name: 'app_activite_index', methods: ['GET'])]
    public function index(Request $request, ActiviteRepository $activities, PaginatorInterface $paginator): Response
    {
        $form = $this->createForm(ActiviteSearchType::class, null, ['action' => $this->generateUrl('app_activite_index')]);
        $form->handleRequest($request);
        $filters = [];
        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $filters = [
                'q' => trim((string) ($data['q'] ?? '')) ?: null,
                'category' => $data['category'] ?? null,
                'minPrice' => $data['minPrice'] ?? null,
                'maxPrice' => $data['maxPrice'] ?? null,
                'location' => trim((string) ($data['location'] ?? '')) ?: null,
                'available' => isset($data['availability']) && $data['availability'] !== ''
                    ? $data['availability'] === '1'
                    : null,
            ];
        }

        return $this->render('activite/index.html.twig', [
            'form' => $form,
            'activities' => $paginator->paginate(
                $activities->searchQuery($filters),
                $request->query->getInt('page', 1),
                9,
                ['distinct' => true, 'wrap-queries' => true],
            ),
        ]);
    }

    #[Route('/{slug}', name: 'app_activite_show', methods: ['GET'], requirements: ['slug' => '[a-z0-9\-]+'])]
    public function show(
        #[MapEntity(mapping: ['slug' => 'slug'])] Activite $activity,
        ActiviteSessionRepository $sessions,
    ): Response {
        if (!$activity->getCategory()?->isActive()) {
            throw $this->createNotFoundException();
        }
        return $this->render('activite/show.html.twig', [
            'activity' => $activity,
            'sessions' => $sessions->upcomingForActivity($activity),
            'booking' => $activity->isAvailable()
                ? $this->createForm(ActiviteBookingType::class, null, [
                    'activity' => $activity,
                    'action' => $this->generateUrl('app_activite_book', ['slug' => $activity->getSlug()]),
                ])
                : null,
        ]);
    }

    #[Route('/{slug}/reserver', name: 'app_activite_book', methods: ['POST'], requirements: ['slug' => '[a-z0-9\-]+'])]
    #[IsGranted('ROLE_USER')]
    public function book(
        #[MapEntity(mapping: ['slug' => 'slug'])] Activite $activity,
        Request $request,
        ActiviteSessionRepository $sessions,
        ActiviteBookingManager $bookingManager,
    ): Response {
        if (!$activity->isAvailable() || !$activity->getCategory()?->isActive()) {
            throw $this->createNotFoundException();
        }

        $form = $this->createForm(ActiviteBookingType::class, null, [
            'activity' => $activity,
            'action' => $this->generateUrl('app_activite_book', ['slug' => $activity->getSlug()]),
        ]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $user = $this->getUser();
            if (!$user instanceof User) {
                throw $this->createAccessDeniedException();
            }
            try {
                $reservation = $bookingManager->book(
                    $form->get('session')->getData(),
                    $user,
                    (int) $form->get('participants')->getData(),
                );
                $this->addFlash('success', sprintf('Votre réservation %s a été enregistrée.', $reservation->getReference()));
                return $this->redirectToRoute('app_account_activite_reservation_show', ['reference' => $reservation->getReference()]);
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->render('activite/show.html.twig', [
            'activity' => $activity,
            'sessions' => $sessions->upcomingForActivity($activity),
            'booking' => $form,
        ], new Response(null, $form->isSubmitted() ? 422 : 200));
    }
}
