<?php

namespace App\Service;

use App\Entity\Edition;
use App\Entity\Exemplaire;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\Transfert;
use App\Entity\Utilisateur;
use App\Enum\StatutExemplaire;
use App\Enum\StatutReservation;
use App\Exception\RegleMetierException;
use App\Repository\AbonnementRepository;
use App\Repository\ExemplaireRepository;
use App\Repository\PretRepository;
use App\Repository\ReservationRepository;
use App\Repository\TransfertRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;

class ReservationService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ReservationRepository $reservations,
        private readonly ExemplaireRepository $exemplaires,
        private readonly PretRepository $prets,
        private readonly AbonnementRepository $abonnements,
        private readonly TransfertRepository $transferts,
        private readonly FileAttente $file,
        private readonly ClockInterface $horloge,
    ) {
    }

    public function reserver(Utilisateur $adherent, Edition $edition, Site $siteRetrait): Reservation
    {
        return $this->em->wrapInTransaction(function () use ($adherent, $edition, $siteRetrait): Reservation {
            $this->file->verrouiller($edition);

            if (null === $this->abonnements->actif($adherent, $this->horloge->now())) {
                throw new RegleMetierException('Cet adhérent n\'a pas d\'abonnement en cours.');
            }
            if (null !== $this->reservations->activePour($adherent, $edition)) {
                throw new RegleMetierException('Cet adhérent a déjà réservé ce document.');
            }
            if ($this->prets->aEnCours($adherent, $edition)) {
                throw new RegleMetierException('Cet adhérent a déjà ce document en prêt.');
            }

            $reservation = (new Reservation())
                ->setUtilisateur($adherent)
                ->setEdition($edition)
                ->setSiteRetrait($siteRetrait)
                ->setCreeLe($this->horloge->now());
            $this->em->persist($reservation);
            $this->em->flush();

            // Un exemplaire libre ? On préfère celui qui est déjà sur le site de retrait.
            $libre = $this->exemplaires->findOneBy(['edition' => $edition, 'statut' => StatutExemplaire::Disponible, 'siteActuel' => $siteRetrait])
                ?? $this->exemplaires->findOneBy(['edition' => $edition, 'statut' => StatutExemplaire::Disponible]);
            if (null !== $libre) {
                $this->file->liberer($libre);
            }

            return $reservation;
        });
    }

    public function annuler(Reservation $reservation): void
    {
        $this->em->wrapInTransaction(function () use ($reservation): void {
            $this->file->verrouiller($reservation->getEdition());
            $this->em->refresh($reservation);
            $this->clore($reservation, StatutReservation::Annulee);
        });
    }

    /** Clôt les mises de côté dépassées et sert les suivants. Retourne le nombre de réservations expirées. */
    public function expirer(): int
    {
        $nombre = 0;
        foreach ($this->reservations->depassees($this->horloge->now()) as $reservation) {
            $nombre += $this->em->wrapInTransaction(function () use ($reservation): int {
                $this->file->verrouiller($reservation->getEdition());
                $this->em->refresh($reservation);

                // Elle a pu être retirée entre-temps
                if (StatutReservation::Disponible !== $reservation->getStatut()) {
                    return 0;
                }
                $this->clore($reservation, StatutReservation::Expiree);

                return 1;
            });
        }

        return $nombre;
    }

    public function recevoirTransfert(Exemplaire $exemplaire): void
    {
        $this->em->wrapInTransaction(function () use ($exemplaire): void {
            $this->file->verrouiller($exemplaire->getEdition());
            $this->em->refresh($exemplaire);

            $transfert = $this->transferts->findOneBy(['exemplaire' => $exemplaire, 'recuLe' => null])
                ?? throw new RegleMetierException('Aucun transfert en cours pour cet exemplaire.');

            $transfert->setRecuLe($this->horloge->now());
            $exemplaire->setSiteActuel($transfert->getSiteArrivee());

            $reservation = $this->reservations->findOneBy(['exemplaire' => $exemplaire, 'statut' => StatutReservation::EnAttente]);
            $this->em->flush();

            if (null !== $reservation && $reservation->getSiteRetrait() === $exemplaire->getSiteActuel()) {
                $this->file->mettreDeCote($reservation);

                return;
            }

            // Réservation annulée pendant le trajet : l'exemplaire repart dans la file
            $reservation?->setExemplaire(null);
            $this->em->flush();
            $this->file->liberer($exemplaire);
        });
    }

    private function clore(Reservation $reservation, StatutReservation $statut): void
    {
        if (!\in_array($reservation->getStatut(), [StatutReservation::EnAttente, StatutReservation::Disponible], true)) {
            throw new RegleMetierException('Cette réservation est déjà close.');
        }

        $misDeCote = StatutReservation::Disponible === $reservation->getStatut() ? $reservation->getExemplaire() : null;
        $reservation->setStatut($statut);
        $this->em->flush();

        if (null !== $misDeCote) {
            $this->file->liberer($misDeCote);
        }
    }
}
