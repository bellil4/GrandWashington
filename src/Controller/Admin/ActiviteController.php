<?php

namespace App\Controller\Admin;

use App\Entity\Activite;
use App\Entity\ActiviteCategorie;
use App\Form\Admin\ActiviteType;
use App\Repository\ActiviteCategorieRepository;
use App\Repository\ActiviteRepository;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin/activites')]
class ActiviteController extends AbstractAdminController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FileUploader $uploader,
        private readonly SluggerInterface $slugger,
    ) {
    }

    #[Route('', name: 'admin_activite_index', methods: ['GET'])]
    public function index(Request $request, ActiviteRepository $activities, ActiviteCategorieRepository $categories, PaginatorInterface $paginator): Response
    {
        $query = mb_substr(trim((string) $request->query->get('q')), 0, 60) ?: null;
        $categoryId = $request->query->getInt('categorie') ?: null;

        return $this->render('admin/activite/index.html.twig', [
            'activities' => $paginator->paginate(
                $activities->adminQuery($query, $categoryId),
                $request->query->getInt('page', 1),
                10,
                ['sortFieldAllowList' => ['a.name', 'a.price', 'a.capacity']],
            ),
            'categories' => $categories->findBy([], ['name' => 'ASC']),
            'q' => $query,
            'categoryId' => $categoryId,
        ]);
    }

    #[Route('/nouvelle', name: 'admin_activite_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $activity = new Activite();
        $form = $this->createForm(ActiviteType::class, $activity);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->save($activity, $form);
            $this->addFlash('success', sprintf('L’activité « %s » a été créée.', $activity->getName()));
            return $this->redirectToRoute('admin_activite_show', ['id' => $activity->getId()]);
        }

        return $this->render('admin/crud/form.html.twig', [
            'form' => $form,
            'title' => 'Nouvelle activité',
            'subtitle' => 'Ajoutez une activité au catalogue de l’hôtel.',
            'back_path' => $this->generateUrl('admin_activite_index'),
            'button_label' => 'Créer l’activité',
        ], $this->formStatus($form));
    }

    #[Route('/{id}', name: 'admin_activite_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Activite $activity): Response
    {
        return $this->render('admin/activite/show.html.twig', ['activity' => $activity]);
    }

    #[Route('/{id}/modifier', name: 'admin_activite_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(Request $request, Activite $activity): Response
    {
        $form = $this->createForm(ActiviteType::class, $activity);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->save($activity, $form);
            $this->addFlash('success', 'Activité mise à jour.');
            return $this->redirectToRoute('admin_activite_show', ['id' => $activity->getId()]);
        }

        return $this->render('admin/crud/form.html.twig', [
            'form' => $form,
            'title' => 'Modifier « '.$activity->getName().' »',
            'back_path' => $this->generateUrl('admin_activite_index'),
            'current_image' => $activity->getImage() ? 'uploads/activities/'.$activity->getImage() : null,
        ], $this->formStatus($form));
    }

    #[Route('/{id}/disponibilite', name: 'admin_activite_toggle', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function toggle(Request $request, Activite $activity): Response
    {
        $this->denyUnlessValidToken($request, 'activity-toggle'.$activity->getId());
        $activity->setIsAvailable(!$activity->isAvailable());
        $this->em->flush();
        $this->addFlash('success', sprintf('« %s » est maintenant %s.', $activity->getName(), $activity->isAvailable() ? 'disponible' : 'indisponible'));
        return $this->redirectToRoute('admin_activite_index');
    }

    #[Route('/{id}/supprimer', name: 'admin_activite_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, Activite $activity): Response
    {
        $this->denyUnlessValidToken($request, 'delete'.$activity->getId());
        foreach ($activity->getSessions() as $session) {
            if ($session->getReservations()->count() > 0) {
                $activity->setIsAvailable(false);
                $this->em->flush();
                $this->addFlash('warning', 'Cette activité possède des réservations : elle a été désactivée au lieu d’être supprimée.');
                return $this->redirectToRoute('admin_activite_show', ['id' => $activity->getId()]);
            }
        }

        $this->uploader->remove($activity->getImage(), 'activities');
        $this->em->remove($activity);
        $this->em->flush();
        $this->addFlash('success', 'Activité supprimée.');
        return $this->redirectToRoute('admin_activite_index');
    }

    private function save(Activite $activity, FormInterface $form): void
    {
        $activity->setSlug(strtolower($this->slugger->slug((string) $activity->getName())));
        if ($file = $form->get('imageFile')->getData()) {
            $activity->setImage($this->uploader->upload($file, 'activities', $activity->getImage()));
        }
        $this->em->persist($activity);
        $this->em->flush();
    }
}
