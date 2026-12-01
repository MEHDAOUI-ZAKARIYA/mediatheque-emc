<?php

namespace App\Controller;

use App\Entity\Edition;
use App\Entity\Penalite;
use App\Entity\Pret;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\Utilisateur;
use App\Enum\StatutReservation;
use App\Exception\RegleMetierException;
use App\Service\PretService;
use App\Service\ReservationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Un adhérent ne voit et ne modifie que ses propres données. */
#[IsGranted('ROLE_USER')]
class EspaceAdherentController extends AbstractController
{
    #[Route('/mon-espace', name: 'app_espace', methods: ['GET'])]
    public function index(#[CurrentUser] Utilisateur $moi, EntityManagerInterface $em): Response
    {
        $prets = $em->getRepository(Pret::class);

        return $this->render('public/espace.html.twig', [
            'en_cours' => $prets->findBy(['utilisateur' => $moi, 'dateRetour' => null], ['dateRetourPrevue' => 'ASC']),
            'historique' => $prets->createQueryBuilder('p')
                ->where('p.utilisateur = :moi')->andWhere('p.dateRetour IS NOT NULL')
                ->orderBy('p.dateRetour', 'DESC')->setMaxResults(50)
                ->setParameter('moi', $moi)->getQuery()->getResult(),
            'reservations' => $em->getRepository(Reservation::class)->findBy(
                ['utilisateur' => $moi, 'statut' => [StatutReservation::EnAttente, StatutReservation::Disponible]],
                ['creeLe' => 'ASC'],
            ),
            'penalites' => $em->getRepository(Penalite::class)->createQueryBuilder('x')
                ->join('x.pret', 'p')
                ->where('p.utilisateur = :moi')->andWhere('x.payeeLe IS NULL')
                ->setParameter('moi', $moi)->getQuery()->getResult(),
            'aujourdhui' => new \DateTimeImmutable('today'),
        ]);
    }

    #[Route('/mon-espace/reserver/{id<\d+>}', name: 'app_reserver', methods: ['POST'])]
    #[IsCsrfTokenValid('espace')]
    public function reserver(Edition $edition, Request $request, #[CurrentUser] Utilisateur $moi, EntityManagerInterface $em, ReservationService $reservations): Response
    {
        $site = $em->find(Site::class, $request->request->getInt('site')) ?? throw $this->createNotFoundException();

        try {
            $reservations->reserver($moi, $edition, $site);
            $this->addFlash('succes', 'Votre réservation est enregistrée.');
        } catch (RegleMetierException $e) {
            // Les messages des règles sont rédigés pour le guichet
            $this->addFlash('erreur', str_replace(['Cet adhérent n\'a', 'Cet adhérent a'], ['Vous n\'avez', 'Vous avez'], $e->getMessage()));
        }

        return $this->redirectToRoute('app_espace');
    }

    #[Route('/mon-espace/annuler/{id<\d+>}', name: 'app_annuler', methods: ['POST'])]
    #[IsCsrfTokenValid('espace')]
    public function annuler(Reservation $reservation, #[CurrentUser] Utilisateur $moi, ReservationService $reservations): Response
    {
        if ($reservation->getUtilisateur() !== $moi) {
            throw $this->createNotFoundException();
        }

        try {
            $reservations->annuler($reservation);
            $this->addFlash('succes', 'Réservation annulée.');
        } catch (RegleMetierException $e) {
            $this->addFlash('erreur', $e->getMessage());
        }

        return $this->redirectToRoute('app_espace');
    }

    #[Route('/mon-espace/prolonger/{id<\d+>}', name: 'app_prolonger', methods: ['POST'])]
    #[IsCsrfTokenValid('espace')]
    public function prolonger(Pret $pret, #[CurrentUser] Utilisateur $moi, PretService $prets): Response
    {
        if ($pret->getUtilisateur() !== $moi) {
            throw $this->createNotFoundException();
        }

        try {
            $prets->prolonger($pret);
            $this->addFlash('succes', sprintf('Prêt prolongé jusqu\'au %s.', $pret->getDateRetourPrevue()->format('d/m/Y')));
        } catch (RegleMetierException $e) {
            $this->addFlash('erreur', $e->getMessage());
        }

        return $this->redirectToRoute('app_espace');
    }
}
