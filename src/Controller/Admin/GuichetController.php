<?php

namespace App\Controller\Admin;

use App\Entity\Exemplaire;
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
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Les opérations quotidiennes du bibliothécaire. Les règles sont dans les services. */
#[IsGranted('ROLE_BIBLIOTHECAIRE')]
class GuichetController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PretService $prets,
        private readonly ReservationService $reservations,
    ) {
    }

    #[AdminRoute(path: '/guichet', name: 'guichet', options: ['methods' => ['GET']])]
    public function afficher(): Response
    {
        return $this->render('admin/guichet.html.twig', [
            'sites' => $this->em->getRepository(Site::class)->findBy([], ['nom' => 'ASC']),
            'reservations' => $this->em->getRepository(Reservation::class)->findBy(
                ['statut' => [StatutReservation::EnAttente, StatutReservation::Disponible]],
                ['creeLe' => 'ASC'],
            ),
            'penalites' => $this->em->getRepository(Penalite::class)->findBy(['payeeLe' => null], ['id' => 'DESC'], 20),
        ]);
    }

    #[AdminRoute(path: '/guichet/action', name: 'guichet_action', options: ['methods' => ['POST']])]
    #[IsCsrfTokenValid('guichet')]
    public function agir(Request $request): Response
    {
        $champs = $request->request;

        try {
            $message = match ($champs->getString('action')) {
                'emprunter' => $this->emprunter($champs->getString('email'), $champs->getString('code')),
                'retourner' => $this->retourner($champs->getString('code'), $champs->getInt('site'), $champs->getBoolean('abime')),
                'prolonger' => $this->prolonger($champs->getString('code')),
                'perdu' => $this->perdu($champs->getString('code')),
                'reserver' => $this->reserver($champs->getString('email'), $champs->getString('code'), $champs->getInt('site')),
                'recevoir' => $this->recevoir($champs->getString('code')),
                'annuler' => $this->annuler($champs->getInt('id')),
                'payer' => $this->payer($champs->getInt('id')),
                'expirer' => sprintf('%d réservation(s) expirée(s).', $this->reservations->expirer()),
                default => throw new RegleMetierException('Action inconnue.'),
            };
            $this->addFlash('success', $message);
        } catch (RegleMetierException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('admin_guichet');
    }

    private function emprunter(string $email, string $code): string
    {
        $pret = $this->prets->emprunter($this->adherent($email), $this->exemplaire($code));

        return sprintf('Prêt enregistré, retour prévu le %s.', $pret->getDateRetourPrevue()->format('d/m/Y'));
    }

    private function retourner(string $code, int $site, bool $abime): string
    {
        $exemplaire = $this->exemplaire($code);
        $this->prets->retourner($this->pretEnCours($exemplaire), $this->site($site), $abime);

        return sprintf('Retour enregistré. Exemplaire : %s.', mb_strtolower($exemplaire->getStatut()->libelle()));
    }

    private function prolonger(string $code): string
    {
        $pret = $this->pretEnCours($this->exemplaire($code));
        $this->prets->prolonger($pret);

        return sprintf('Prêt prolongé jusqu\'au %s.', $pret->getDateRetourPrevue()->format('d/m/Y'));
    }

    private function perdu(string $code): string
    {
        $this->prets->declarerPerdu($this->pretEnCours($this->exemplaire($code)));

        return 'Exemplaire déclaré perdu, pénalité appliquée.';
    }

    /** La réservation porte sur l'édition de l'exemplaire désigné. */
    private function reserver(string $email, string $code, int $site): string
    {
        $reservation = $this->reservations->reserver($this->adherent($email), $this->exemplaire($code)->getEdition(), $this->site($site));

        return null === $reservation->getExemplaire() ? 'Réservation ajoutée à la file d\'attente.' : 'Réservation enregistrée, un exemplaire est attribué.';
    }

    private function recevoir(string $code): string
    {
        $exemplaire = $this->exemplaire($code);
        $this->reservations->recevoirTransfert($exemplaire);

        return sprintf('Transfert reçu. Exemplaire : %s.', mb_strtolower($exemplaire->getStatut()->libelle()));
    }

    private function annuler(int $id): string
    {
        $reservation = $this->em->find(Reservation::class, $id) ?? throw new RegleMetierException('Réservation introuvable.');
        $this->reservations->annuler($reservation);

        return 'Réservation annulée.';
    }

    private function payer(int $id): string
    {
        $penalite = $this->em->find(Penalite::class, $id) ?? throw new RegleMetierException('Pénalité introuvable.');
        if (null !== $penalite->getPayeeLe()) {
            throw new RegleMetierException('Pénalité déjà payée.');
        }
        $penalite->setPayeeLe(new \DateTimeImmutable());
        $this->em->flush();

        return 'Paiement enregistré.';
    }

    private function adherent(string $email): Utilisateur
    {
        return $this->em->getRepository(Utilisateur::class)->findOneBy(['email' => trim($email)])
            ?? throw new RegleMetierException('Aucun compte avec cette adresse e-mail.');
    }

    private function exemplaire(string $code): Exemplaire
    {
        return $this->em->getRepository(Exemplaire::class)->findOneBy(['codeBarres' => trim($code)])
            ?? throw new RegleMetierException('Code-barres inconnu.');
    }

    private function pretEnCours(Exemplaire $exemplaire): Pret
    {
        return $this->em->getRepository(Pret::class)->findOneBy(['exemplaire' => $exemplaire, 'dateRetour' => null])
            ?? throw new RegleMetierException('Cet exemplaire n\'est pas en prêt.');
    }

    private function site(int $id): Site
    {
        return $this->em->find(Site::class, $id) ?? throw new RegleMetierException('Site inconnu.');
    }
}
