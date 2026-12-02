<?php
namespace App\Controller;

use App\Repository\CategorieRepository;
use App\Repository\FormationRepository;
use App\Repository\PlaylistRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Description of PlaylistsController
 *
 * @author emds
 */
class PlaylistsController extends AbstractController {
    
    /**
     * 
     * @var PlaylistRepository
     */
    private $playlistRepository;
    
    /**
     * 
     * @var FormationRepository
     */
    private $formationRepository;
    
    /**
     * 
     * @var CategorieRepository
     */
    private $categorieRepository;    
    
    function __construct(PlaylistRepository $playlistRepository, 
            CategorieRepository $categorieRepository,
            FormationRepository $formationRepository) {
        $this->playlistRepository = $playlistRepository;
        $this->categorieRepository = $categorieRepository;
        $this->formationRepository = $formationRepository;
    }
    
    #[Route('/playlists', name: 'playlists')]
    public function index(): Response
    {
        return $this->renderPlaylistList(
            $this->playlistRepository->findAllOrderByName('ASC')
        );
    }

    #[Route('/playlists/tri/{champ}/{ordre}', name: 'playlists.sort')]
    public function sort(string $champ, string $ordre): Response
    {
        $ordre = strtoupper($ordre);
        if (!in_array($ordre, ['ASC', 'DESC'], true)) {
            throw $this->createNotFoundException('Ordre de tri invalide.');
        }

        if ($champ === 'name') {
            $playlists = $this->playlistRepository->findAllOrderByName($ordre);
        } elseif ($champ === 'formations') {
            $playlists = $this->playlistRepository->findAllOrderByFormationCount($ordre);
        } else {
            throw $this->createNotFoundException('Champ de tri inconnu.');
        }

        return $this->renderPlaylistList($playlists);
    }

    #[Route('/playlists/recherche/{champ}/{table}', name: 'playlists.findallcontain')]
    public function findAllContain($champ, Request $request, $table=""): Response{
        $valeur = $request->get("recherche");
        $playlists = $this->playlistRepository->findByContainValue($champ, $valeur, $table);
        return $this->renderPlaylistList($playlists, [
            'valeur' => $valeur,
            'table' => $table,
        ]);
    }  

    #[Route('/playlists/playlist/{id}', name: 'playlists.showone')]
    public function showOne($id): Response{
        $playlist = $this->playlistRepository->find($id);
        $playlistCategories = $this->categorieRepository->findAllForOnePlaylist($id);
        $playlistFormations = $this->formationRepository->findAllForOnePlaylist($id);
        return $this->render("pages/playlist.html.twig", [
            'playlist' => $playlist,
            'playlistcategories' => $playlistCategories,
            'playlistformations' => $playlistFormations
        ]);        
    }       
    
    /**
     * Centralise les données communes de la page des playlists.
     *
     * @param array $playlists
     * @param array $options
     */
    private function renderPlaylistList(array $playlists, array $options = []): Response
    {
        return $this->render('pages/playlists.html.twig', array_merge([
            'playlists' => $playlists,
            'categories' => $this->categorieRepository->findAll(),
        ], $options));
    }


}
