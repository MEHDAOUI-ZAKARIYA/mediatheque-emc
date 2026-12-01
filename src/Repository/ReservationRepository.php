<?php

namespace App\Repository;

use App\Entity\Edition;
use App\Entity\Utilisateur;
use App\Enum\StatutReservation;
use App\Entity\Reservation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Reservation> */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    /** Le premier réservant sans exemplaire attribué. */
    public function premiereEnAttente(Edition $edition): ?Reservation
    {
        return $this->findOneBy(
            ['edition' => $edition, 'statut' => StatutReservation::EnAttente, 'exemplaire' => null],
            ['creeLe' => 'ASC', 'id' => 'ASC'],
        );
    }

    public function quelquUnAttend(Edition $edition): bool
    {
        return null !== $this->premiereEnAttente($edition);
    }

    public function activePour(Utilisateur $utilisateur, Edition $edition): ?Reservation
    {
        return $this->findOneBy([
            'utilisateur' => $utilisateur,
            'edition' => $edition,
            'statut' => [StatutReservation::EnAttente, StatutReservation::Disponible],
        ]);
    }

    /** @return list<Reservation> */
    public function depassees(\DateTimeInterface $maintenant): array
    {
        return $this->createQueryBuilder('r')
            ->where('r.statut = :statut')
            ->andWhere('r.expireLe < :maintenant')
            ->setParameter('statut', StatutReservation::Disponible)
            ->setParameter('maintenant', \DateTimeImmutable::createFromInterface($maintenant), 'datetime_immutable')
            ->orderBy('r.expireLe', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
