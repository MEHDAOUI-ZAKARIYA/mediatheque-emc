<?php

namespace App\Repository;

use App\Entity\Utilisateur;
use App\Entity\Abonnement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Abonnement> */
class AbonnementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Abonnement::class);
    }

    public function actif(Utilisateur $utilisateur, \DateTimeInterface $jour): ?Abonnement
    {
        return $this->createQueryBuilder('a')
            ->where('a.utilisateur = :utilisateur')
            ->andWhere('a.dateDebut <= :jour')
            ->andWhere('a.dateFin >= :jour')
            ->setParameter('utilisateur', $utilisateur)
            ->setParameter('jour', \DateTimeImmutable::createFromInterface($jour)->setTime(0, 0), 'date_immutable')
            ->orderBy('a.dateDebut', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /** Un adhérent n'a qu'un abonnement à la fois. */
    public function chevauche(Abonnement $abonnement): bool
    {
        $requete = $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->where('a.utilisateur = :utilisateur')
            ->andWhere('a.dateDebut <= :fin')
            ->andWhere('a.dateFin >= :debut')
            ->setParameter('utilisateur', $abonnement->getUtilisateur())
            ->setParameter('debut', $abonnement->getDateDebut(), 'date_immutable')
            ->setParameter('fin', $abonnement->getDateFin(), 'date_immutable');

        if (null !== $abonnement->getId()) {
            $requete->andWhere('a.id != :id')->setParameter('id', $abonnement->getId());
        }

        return (int) $requete->getQuery()->getSingleScalarResult() > 0;
    }
}
