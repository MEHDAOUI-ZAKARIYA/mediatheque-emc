<?php

namespace App\OpenLibrary;

use App\Entity\Edition;
use App\Entity\Oeuvre;
use App\Entity\Personne;
use App\Enum\Support;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Crée des fiches du catalogue à partir d'ISBN.
 * Règle (docs/DECISIONS.md) : on ne modifie jamais une fiche existante ; Open Library ne sert qu'à créer.
 */
class ImportService
{
    public const MAX_PAR_LOT = 50;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly OpenLibraryClient $client,
    ) {
    }

    /**
     * @param list<string> $saisies un ISBN par entrée, avec ou sans tirets
     *
     * @return list<ResultatImport> un résultat par saisie, dans l'ordre
     *
     * @throws ServiceIndisponibleException
     * @throws \InvalidArgumentException    si le lot dépasse la taille autorisée
     */
    public function importer(array $saisies, Support $support): array
    {
        if (\count($saisies) > self::MAX_PAR_LOT) {
            throw new \InvalidArgumentException(sprintf('Un lot ne peut pas dépasser %d ISBN.', self::MAX_PAR_LOT));
        }

        $editions = $this->em->getRepository(Edition::class);
        $resultats = [];
        $aChercher = [];

        // 1. Contrôle local : format, doublons dans le lot, fiches déjà présentes
        foreach ($saisies as $saisie) {
            $isbn = Isbn::normaliser($saisie);
            if (null === $isbn) {
                $resultats[] = new ResultatImport($saisie, ResultatImport::INVALIDE);
            } elseif (isset($aChercher[$isbn])) {
                continue;
            } elseif (null !== ($existante = $editions->findOneBy(['isbn' => $isbn]))) {
                $resultats[] = new ResultatImport($isbn, ResultatImport::EXISTANT, (string) $existante->getOeuvre()->getTitre(), [], $existante->getId());
                $aChercher[$isbn] = false;
            } else {
                $aChercher[$isbn] = true;
                $resultats[] = $isbn;
            }
        }

        // 2. Une seule série de requêtes pour tout le lot
        $notices = $this->client->chercher(array_keys(array_filter($aChercher)));

        // 3. Création, une fiche à la fois
        return array_map(function (ResultatImport|string $element) use ($notices, $support): ResultatImport {
            if ($element instanceof ResultatImport) {
                return $element;
            }

            return isset($notices[$element])
                ? $this->creer($element, $notices[$element], $support)
                : new ResultatImport($element, ResultatImport::INTROUVABLE);
        }, $resultats);
    }

    private function creer(string $isbn, NoticeExterne $notice, Support $support): ResultatImport
    {
        $edition = $this->em->wrapInTransaction(function () use ($isbn, $notice, $support): Edition {
            $personnes = array_map($this->personne(...), $notice->auteurs);
            // Les nouveaux auteurs doivent avoir un identifiant pour chercher une œuvre existante
            $this->em->flush();
            $oeuvre = $this->oeuvreExistante($notice->titre, $personnes) ?? $this->nouvelleOeuvre($notice->titre, $personnes);

            $edition = (new Edition())
                ->setOeuvre($oeuvre)
                ->setIsbn($isbn)
                ->setSupport($support)
                ->setEditeur($notice->editeur)
                ->setAnneePublication($notice->annee)
                ->setCouvertureUrl($notice->couvertureUrl);
            $this->em->persist($edition);
            $this->em->flush();

            return $edition;
        });

        return new ResultatImport($isbn, ResultatImport::CREE, $notice->titre, $notice->manques(), $edition->getId());
    }

    /**
     * Même titre et au moins un auteur en commun : c'est la même œuvre (autre édition).
     *
     * @param list<Personne> $auteurs
     */
    private function oeuvreExistante(string $titre, array $auteurs): ?Oeuvre
    {
        if ([] === $auteurs) {
            return null;
        }

        return $this->em->getRepository(Oeuvre::class)->createQueryBuilder('o')
            ->join('o.auteurs', 'a')
            ->where('o.titre = :titre')
            ->andWhere('a IN (:auteurs)')
            ->setParameter('titre', $titre)
            ->setParameter('auteurs', $auteurs)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /** @param list<Personne> $auteurs */
    private function nouvelleOeuvre(string $titre, array $auteurs): Oeuvre
    {
        $oeuvre = (new Oeuvre())->setTitre($titre);
        foreach ($auteurs as $auteur) {
            $oeuvre->addAuteur($auteur);
        }
        $this->em->persist($oeuvre);

        return $oeuvre;
    }

    /** « Victor Hugo » : le dernier mot est le nom, le reste le prénom. Réutilise la personne si elle existe. */
    private function personne(string $nomComplet): Personne
    {
        $mots = preg_split('/\s+/', trim($nomComplet), -1, \PREG_SPLIT_NO_EMPTY) ?: [$nomComplet];
        $nom = array_pop($mots);
        $prenom = [] === $mots ? null : implode(' ', $mots);

        $existante = $this->em->getRepository(Personne::class)->findOneBy(['nom' => $nom, 'prenom' => $prenom]);
        if (null !== $existante) {
            return $existante;
        }

        $personne = (new Personne())->setNom($nom)->setPrenom($prenom);
        $this->em->persist($personne);

        return $personne;
    }
}
