<?php

namespace App\Service;

use App\Entity\Exemplaire;
use App\Entity\Penalite;
use App\Entity\Pret;
use App\Entity\Site;
use App\Entity\Utilisateur;
use App\Enum\MotifPenalite;
use App\Enum\StatutExemplaire;
use App\Enum\StatutReservation;
use App\Exception\RegleMetierException;
use App\Repository\AbonnementRepository;
use App\Repository\PretRepository;
use App\Repository\ReservationRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;

class PretService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PretRepository $prets,
        private readonly AbonnementRepository $abonnements,
        private readonly ReservationRepository $reservations,
        private readonly FileAttente $file,
        private readonly ClockInterface $horloge,
    ) {
    }

    public function emprunter(Utilisateur $adherent, Exemplaire $exemplaire): Pret
    {
        return $this->em->wrapInTransaction(function () use ($adherent, $exemplaire): Pret {
            $this->file->verrouiller($exemplaire->getEdition());
            // Verrou sur l'adhérent : la limite de prêts reste vraie avec deux guichets
            $this->em->refresh($adherent, LockMode::PESSIMISTIC_WRITE);
            $this->em->refresh($exemplaire);

            $aujourdhui = $this->aujourdhui();
            $abonnement = $this->abonnements->actif($adherent, $aujourdhui)
                ?? throw new RegleMetierException('Cet adhérent n\'a pas d\'abonnement en cours.');
            $formule = $abonnement->getFormule();

            if ($this->prets->count(['utilisateur' => $adherent, 'dateRetour' => null]) >= $formule->getMaxPrets()) {
                throw new RegleMetierException(sprintf('Limite atteinte : la formule %s autorise %d prêts simultanés.', $formule->getNom(), $formule->getMaxPrets()));
            }

            $reservation = null;
            if (StatutExemplaire::MisDeCote === $exemplaire->getStatut()) {
                $reservation = $this->reservations->findOneBy(['exemplaire' => $exemplaire, 'statut' => StatutReservation::Disponible]);
                if ($reservation?->getUtilisateur() !== $adherent) {
                    throw new RegleMetierException('Cet exemplaire est mis de côté pour un autre adhérent.');
                }
            } elseif (StatutExemplaire::Disponible !== $exemplaire->getStatut()) {
                throw new RegleMetierException(sprintf('Exemplaire non empruntable (statut : %s).', $exemplaire->getStatut()->libelle()));
            }

            $reservation?->setStatut(StatutReservation::Honoree);
            $exemplaire->setStatut(StatutExemplaire::Emprunte);

            $pret = (new Pret())
                ->setUtilisateur($adherent)
                ->setExemplaire($exemplaire)
                ->setDateEmprunt($aujourdhui)
                ->setDateRetourPrevue($aujourdhui->modify(sprintf('+%d days', $formule->getDureePretJours())));
            $this->em->persist($pret);

            return $pret;
        });
    }

    /**
     * Retour sur le site actuel de l'exemplaire ou sur un autre site.
     */
    public function retourner(Pret $pret, Site $siteRetour, bool $abime = false): void
    {
        $this->em->wrapInTransaction(function () use ($pret, $siteRetour, $abime): void {
            $exemplaire = $this->cloturer($pret);
            $exemplaire->setSiteActuel($siteRetour);

            if ($abime) {
                $exemplaire->setStatut(StatutExemplaire::Abime);
                $this->penaliser($pret, MotifPenalite::Degradation, Tarifs::DEGRADATION);

                return;
            }

            $this->file->liberer($exemplaire);
        });
    }

    public function declarerPerdu(Pret $pret): void
    {
        $this->em->wrapInTransaction(function () use ($pret): void {
            $this->cloturer($pret)->setStatut(StatutExemplaire::Perdu);
            $this->penaliser($pret, MotifPenalite::Perte, Tarifs::PERTE);
        });
    }

    public function prolonger(Pret $pret): void
    {
        $this->em->wrapInTransaction(function () use ($pret): void {
            $edition = $pret->getExemplaire()->getEdition();
            $this->file->verrouiller($edition);
            $this->em->refresh($pret);

            $aujourdhui = $this->aujourdhui();

            if (null !== $pret->getDateRetour()) {
                throw new RegleMetierException('Ce prêt est déjà terminé.');
            }
            if ($pret->getDateRetourPrevue() < $aujourdhui) {
                throw new RegleMetierException('Un prêt en retard ne peut pas être prolongé.');
            }

            $formule = $this->abonnements->actif($pret->getUtilisateur(), $aujourdhui)?->getFormule()
                ?? throw new RegleMetierException('Cet adhérent n\'a pas d\'abonnement en cours.');

            if ($pret->getNbProlongations() >= $formule->getMaxProlongations()) {
                throw new RegleMetierException('Nombre maximal de prolongations atteint.');
            }
            if ($this->reservations->quelquUnAttend($edition)) {
                throw new RegleMetierException('Prolongation refusée : un adhérent attend ce document.');
            }

            $pret
                ->setDateRetourPrevue($pret->getDateRetourPrevue()->modify(sprintf('+%d days', $formule->getDureePretJours())))
                ->setNbProlongations($pret->getNbProlongations() + 1);
        });
    }

    /** Termine le prêt et applique la pénalité de retard. */
    private function cloturer(Pret $pret): Exemplaire
    {
        $exemplaire = $pret->getExemplaire();
        $this->file->verrouiller($exemplaire->getEdition());
        $this->em->refresh($pret);
        $this->em->refresh($exemplaire);

        if (null !== $pret->getDateRetour()) {
            throw new RegleMetierException('Ce prêt est déjà terminé.');
        }

        $aujourdhui = $this->aujourdhui();
        $pret->setDateRetour($aujourdhui);

        $montant = Tarifs::retard($pret->getDateRetourPrevue(), $aujourdhui);
        if ($montant > 0) {
            $this->penaliser($pret, MotifPenalite::Retard, $montant);
        }

        return $exemplaire;
    }

    private function penaliser(Pret $pret, MotifPenalite $motif, int $montant): void
    {
        $this->em->persist((new Penalite())->setPret($pret)->setMotif($motif)->setMontantCentimes($montant));
    }

    private function aujourdhui(): \DateTimeImmutable
    {
        return \DateTimeImmutable::createFromInterface($this->horloge->now())->setTime(0, 0);
    }
}
