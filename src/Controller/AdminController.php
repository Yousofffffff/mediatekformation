<?php
namespace App\Controller;

use App\Entity\Categorie;
use App\Entity\Formation;
use App\Entity\Playlist;
use App\Form\CategorieType;
use App\Form\FormationType;
use App\Form\PlaylistType;
use App\Repository\CategorieRepository;
use App\Repository\FormationRepository;
use App\Repository\PlaylistRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin', name: 'admin_')]
class AdminController extends AbstractController
{
    #[Route('', name: 'home', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/index.html.twig');
    }

    #[Route('/formations', name: 'formations', methods: ['GET'])]
    public function formations(FormationRepository $repository): Response
    {
        return $this->render('admin/list.html.twig', ['heading' => 'Formations', 'items' => $repository->findBy([], ['title' => 'ASC']), 'kind' => 'formation']);
    }

    #[Route('/formations/ajouter', name: 'formation_new', methods: ['GET', 'POST'])]
    public function newFormation(Request $request, EntityManagerInterface $em): Response
    {
        return $this->editForm($request, $em, new Formation(), FormationType::class, 'Formation', 'admin_formations');
    }

    #[Route('/formations/{id}/modifier', name: 'formation_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function editFormation(Formation $formation, Request $request, EntityManagerInterface $em): Response
    {
        return $this->editForm($request, $em, $formation, FormationType::class, 'Formation', 'admin_formations');
    }

    #[Route('/formations/{id}/supprimer', name: 'formation_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function deleteFormation(Formation $formation, Request $request, EntityManagerInterface $em): Response
    {
        $this->verifyDeleteToken($request, 'formation_'.$formation->getId());
        $em->remove($formation);
        $em->flush();
        $this->addFlash('success', 'Formation supprimée.');
        return $this->redirectToRoute('admin_formations');
    }

    #[Route('/playlists', name: 'playlists', methods: ['GET'])]
    public function playlists(PlaylistRepository $repository): Response
    {
        return $this->render('admin/list.html.twig', ['heading' => 'Playlists', 'items' => $repository->findBy([], ['name' => 'ASC']), 'kind' => 'playlist']);
    }

    #[Route('/playlists/ajouter', name: 'playlist_new', methods: ['GET', 'POST'])]
    public function newPlaylist(Request $request, EntityManagerInterface $em): Response
    {
        return $this->editForm($request, $em, new Playlist(), PlaylistType::class, 'Playlist', 'admin_playlists');
    }

    #[Route('/playlists/{id}/modifier', name: 'playlist_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function editPlaylist(Playlist $playlist, Request $request, EntityManagerInterface $em): Response
    {
        return $this->editForm($request, $em, $playlist, PlaylistType::class, 'Playlist', 'admin_playlists');
    }

    #[Route('/playlists/{id}/supprimer', name: 'playlist_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function deletePlaylist(Playlist $playlist, Request $request, EntityManagerInterface $em): Response
    {
        $this->verifyDeleteToken($request, 'playlist_'.$playlist->getId());
        if (!$playlist->getFormations()->isEmpty()) {
            $this->addFlash('danger', 'Suppression impossible : cette playlist contient des formations. Déplacez-les ou supprimez-les d’abord.');
            return $this->redirectToRoute('admin_playlists');
        }
        $em->remove($playlist);
        $em->flush();
        $this->addFlash('success', 'Playlist supprimée.');
        return $this->redirectToRoute('admin_playlists');
    }

    #[Route('/categories', name: 'categories', methods: ['GET'])]
    public function categories(CategorieRepository $repository): Response
    {
        return $this->render('admin/list.html.twig', ['heading' => 'Catégories', 'items' => $repository->findBy([], ['name' => 'ASC']), 'kind' => 'categorie']);
    }

    #[Route('/categories/ajouter', name: 'categorie_new', methods: ['GET', 'POST'])]
    public function newCategorie(Request $request, EntityManagerInterface $em): Response
    {
        return $this->editForm($request, $em, new Categorie(), CategorieType::class, 'Catégorie', 'admin_categories');
    }

    #[Route('/categories/{id}/supprimer', name: 'categorie_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function deleteCategorie(Categorie $categorie, Request $request, EntityManagerInterface $em): Response
    {
        $this->verifyDeleteToken($request, 'categorie_'.$categorie->getId());
        // Nettoyer le côté propriétaire de la relation ManyToMany avant suppression.
        foreach ($categorie->getFormations()->toArray() as $formation) {
            $formation->removeCategory($categorie);
        }
        $em->remove($categorie);
        $em->flush();
        $this->addFlash('success', 'Catégorie supprimée et associations détachées.');
        return $this->redirectToRoute('admin_categories');
    }

    private function verifyDeleteToken(Request $request, string $tokenId): void
    {
        if (!$this->isCsrfTokenValid($tokenId, (string) $request->request->get('_token', ''))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }

    private function editForm(Request $request, EntityManagerInterface $em, object $entity, string $formType, string $heading, string $redirect): Response
    {
        $isNew = null === $entity->getId();
        $form = $this->createForm($formType, $entity);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($entity);
            $em->flush();
            $this->addFlash('success', $heading . ($isNew ? ' ajoutée.' : ' modifiée.'));
            return $this->redirectToRoute($redirect);
        }
        return $this->render('admin/form.html.twig', ['form' => $form->createView(), 'heading' => ($isNew ? 'Ajouter : ' : 'Modifier : ') . $heading, 'back_route' => $redirect]);
    }
}
