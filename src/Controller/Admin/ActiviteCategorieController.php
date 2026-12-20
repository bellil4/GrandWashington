<?php

namespace App\Controller\Admin;

use App\Entity\ActiviteCategorie;
use App\Form\Admin\ActiviteCategorieType;
use App\Repository\ActiviteCategorieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin/categories-activites')]
class ActiviteCategorieController extends AbstractAdminController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SluggerInterface $slugger,
    ) {
    }

    #[Route('', name: 'admin_activite_categorie_index', methods: ['GET'])]
    public function index(ActiviteCategorieRepository $categories): Response
    {
        return $this->render('admin/activite_categorie/index.html.twig', [
            'categories' => $categories->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/nouvelle', name: 'admin_activite_categorie_new', methods: ['GET', 'POST'])]
    #[Route('/{id}/modifier', name: 'admin_activite_categorie_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function form(Request $request, ?ActiviteCategorie $category = null): Response
    {
        $isNew = $category === null;
        $category ??= new ActiviteCategorie();
        $form = $this->createForm(ActiviteCategorieType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $category->setSlug(strtolower($this->slugger->slug((string) $category->getName())));
            $this->em->persist($category);
            $this->em->flush();
            $this->addFlash('success', $isNew ? 'Catégorie créée.' : 'Catégorie mise à jour.');
            return $this->redirectToRoute('admin_activite_categorie_index');
        }

        return $this->render('admin/crud/form.html.twig', [
            'form' => $form,
            'title' => $isNew ? 'Nouvelle catégorie d’activité' : 'Modifier « '.$category->getName().' »',
            'back_path' => $this->generateUrl('admin_activite_categorie_index'),
        ], $this->formStatus($form));
    }

    #[Route('/{id}/supprimer', name: 'admin_activite_categorie_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, ActiviteCategorie $category): Response
    {
        $this->denyUnlessValidToken($request, 'delete'.$category->getId());
        if ($category->getActivities()->count() > 0) {
            $this->addFlash('warning', 'Des activités sont rattachées à cette catégorie : désactivez-la plutôt que de la supprimer.');
        } else {
            $this->em->remove($category);
            $this->em->flush();
            $this->addFlash('success', 'Catégorie supprimée.');
        }
        return $this->redirectToRoute('admin_activite_categorie_index');
    }
}
