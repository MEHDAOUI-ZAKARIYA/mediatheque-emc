<?php

namespace App\Repository;

use App\Entity\Edition;
use App\Entity\Utilisateur;
use App\Entity\Pret;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Pret> */
class PretRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Pret::class);
    }

    public function aEnCours(Utilisateur $utilisateur, Edition $edition): bool
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->join('p.exemplaire', 'e')
            ->where('p.utilisateur = :utilisateur')
            ->andWhere('e.edition = :edition')
            ->andWhere('p.dateRetour IS NULL')
            ->setParameter('utilisateur', $utilisateur)
            ->setParameter('edition', $edition)
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }
}
