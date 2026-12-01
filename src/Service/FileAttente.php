<?php

namespace App\Service;

use App\Entity\Edition;
use App\Entity\Exemplaire;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\Transfert;
use App\Enum\StatutExemplaire;
use App\Enum\StatutReservation;
use App\Repository\ReservationRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;

/**
 * Décide où va un exemplaire qui se libère. Toutes les méthodes sont appelées dans une transaction.
 */
class FileAttente
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ReservationRepository $reservations,
        private readonly ClockInterface $horloge,
    ) {
    }

    /**
     * Verrouille l'édition : deux guichets ne peuvent pas attribuer le même document en même temps.
     * À appeler au début de la transaction, avant toute autre lecture.
     */
    public function verrouiller(Edition $edition): void
    {
        $this->em->refresh($edition, LockMode::PESSIMISTIC_WRITE);
    }

    /**
     * Sert le premier réservant ; à défaut, renvoie l'exemplaire vers son site de rattachement.
     */
    public function liberer(Exemplaire $exemplaire): ?Reservation
    {
        $suivante = $this->reservations->premiereEnAttente($exemplaire->getEdition());

        if (null === $suivante) {
            if ($exemplaire->getSiteActuel() === $exemplaire->getSiteRattachement()) {
                $exemplaire->setStatut(StatutExemplaire::Disponible);
            } else {
                $this->expedier($exemplaire, $exemplaire->getSiteRattachement());
            }
        } else {
            $suivante->setExemplaire($exemplaire);

            if ($exemplaire->getSiteActuel() === $suivante->getSiteRetrait()) {
                $this->mettreDeCote($suivante);
            } else {
                $this->expedier($exemplaire, $suivante->getSiteRetrait());
            }
        }

        // Les requêtes suivantes doivent voir cette attribution
        $this->em->flush();

        return $suivante;
    }

    public function mettreDeCote(Reservation $reservation): void
    {
        $reservation->getExemplaire()->setStatut(StatutExemplaire::MisDeCote);
        $reservation
            ->setStatut(StatutReservation::Disponible)
            ->setExpireLe($this->horloge->now()->modify(sprintf('+%d days', Tarifs::JOURS_MISE_DE_COTE)));
    }

    private function expedier(Exemplaire $exemplaire, Site $destination): void
    {
        $exemplaire->setStatut(StatutExemplaire::EnTransfert);
        $this->em->persist((new Transfert())
            ->setExemplaire($exemplaire)
            ->setSiteDepart($exemplaire->getSiteActuel())
            ->setSiteArrivee($destination)
            ->setExpedieLe($this->horloge->now()));
    }
}
