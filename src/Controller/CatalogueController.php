<?php

namespace App\Controller;

use App\Entity\Edition;
use App\Entity\Exemplaire;
use App\Entity\Oeuvre;
use App\Entity\Site;
use App\Enum\Support;
use App\Repository\OeuvreRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Consultation libre, sans compte. */
class CatalogueController extends AbstractController
{
    private const PAR_PAGE = 20;

    #[Route('/catalogue', name: 'app_catalogue', methods: ['GET'])]
    public function index(Request $request, OeuvreRepository $oeuvres): Response
    {
        $recherche = $request->query->all();
        $texte = \is_string($recherche['q'] ?? null) ? mb_substr(trim($recherche['q']), 0, 100) : '';
        $support = \is_string($recherche['support'] ?? null) ? Support::tryFrom($recherche['support']) : null;
        $page = max(1, min(10000, (int) (\is_string($recherche['page'] ?? null) ? $recherche['page'] : 1)));

        $resultats = $oeuvres->rechercher($texte, $support, $page, self::PAR_PAGE);

        return $this->render('public/catalogue.html.twig', [
            'oeuvres' => $resultats,
            'total' => \count($resultats),
            'pages' => max(1, (int) ceil(\count($resultats) / self::PAR_PAGE)),
            'page' => $page,
            'q' => $texte,
            'support' => $support,
            'supports' => Support::cases(),
        ]);
    }

    #[Route('/catalogue/{id<\d+>}', name: 'app_oeuvre', methods: ['GET'])]
    public function oeuvre(Oeuvre $oeuvre, EntityManagerInterface $em): Response
    {
        $editions = [];
        foreach ($em->getRepository(Edition::class)->findBy(['oeuvre' => $oeuvre]) as $edition) {
            $editions[] = [
                'edition' => $edition,
                'exemplaires' => $em->getRepository(Exemplaire::class)->findBy(['edition' => $edition], ['codeBarres' => 'ASC']),
            ];
        }

        return $this->render('public/oeuvre.html.twig', [
            'oeuvre' => $oeuvre,
            'editions' => $editions,
            'sites' => $em->getRepository(Site::class)->findBy([], ['nom' => 'ASC']),
        ]);
    }
}
