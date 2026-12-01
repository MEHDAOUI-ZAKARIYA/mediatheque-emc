<?php

namespace App\Repository;

use App\Entity\Edition;
use App\Enum\Support;
use Doctrine\ORM\Tools\Pagination\Paginator;
use App\Entity\Oeuvre;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Oeuvre> */
class OeuvreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Oeuvre::class);
    }

    /**
     * Recherche par titre, auteur ou ISBN.
     *
     * @return Paginator<Oeuvre>
     */
    public function rechercher(string $texte, ?Support $support, int $page, int $parPage = 20): Paginator
    {
        $requete = $this->createQueryBuilder('o')
            ->leftJoin('o.auteurs', 'a')
            ->orderBy('o.titre', 'ASC')
            ->addOrderBy('o.id', 'ASC')
            ->setFirstResult(($page - 1) * $parPage)
            ->setMaxResults($parPage);

        // Chaque mot doit être trouvé, dans n'importe quel champ
        foreach (preg_split('/\s+/', $texte, -1, \PREG_SPLIT_NO_EMPTY) as $i => $mot) {
            $requete
                ->andWhere(sprintf(
                    'o.titre LIKE :mot%1$d OR a.nom LIKE :mot%1$d OR a.prenom LIKE :mot%1$d OR EXISTS (SELECT i%1$d.id FROM %2$s i%1$d WHERE i%1$d.oeuvre = o AND i%1$d.isbn LIKE :mot%1$d)',
                    $i,
                    Edition::class,
                ))
                ->setParameter('mot'.$i, '%'.addcslashes($mot, '%_\\').'%');
        }

        if (null !== $support) {
            $requete
                ->andWhere(sprintf('EXISTS (SELECT s.id FROM %s s WHERE s.oeuvre = o AND s.support = :support)', Edition::class))
                ->setParameter('support', $support);
        }

        return new Paginator($requete);
    }
}
