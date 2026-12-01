<?php

namespace App\Service;

use Doctrine\DBAL\Connection;
use Symfony\Component\Clock\ClockInterface;

/** Calculs en SQL : la base agrège, sans charger les objets en mémoire. */
class Statistiques
{
    public function __construct(private readonly Connection $db, private readonly ClockInterface $horloge)
    {
    }

    /**
     * Taux de rotation : prêts des 12 derniers mois divisés par le nombre d'exemplaires non perdus.
     *
     * @return list<array{support: string, prets: int, exemplaires: int, taux: float}>
     */
    public function rotation(): array
    {
        $lignes = $this->db->fetchAllAssociative(<<<'SQL'
            SELECT ed.support, COUNT(DISTINCT p.id) AS prets, COUNT(DISTINCT ex.id) AS exemplaires
            FROM exemplaire ex
            JOIN edition ed ON ed.id = ex.edition_id
            LEFT JOIN pret p ON p.exemplaire_id = ex.id AND p.date_emprunt >= :depuis
            WHERE ex.statut <> 'perdu'
            GROUP BY ed.support
            ORDER BY ed.support
            SQL, ['depuis' => $this->horloge->now()->modify('-12 months')->format('Y-m-d')]);

        return array_map(static fn (array $l): array => [
            'support' => $l['support'],
            'prets' => (int) $l['prets'],
            'exemplaires' => (int) $l['exemplaires'],
            'taux' => (int) $l['prets'] / (int) $l['exemplaires'],
        ], $lignes);
    }

    /** @return list<array{titre: string, prets: int|string}> */
    public function plusEmpruntes(int $limite = 10): array
    {
        return $this->db->fetchAllAssociative(sprintf(<<<'SQL'
            SELECT o.titre, COUNT(p.id) AS prets
            FROM pret p
            JOIN exemplaire ex ON ex.id = p.exemplaire_id
            JOIN edition ed ON ed.id = ex.edition_id
            JOIN oeuvre o ON o.id = ed.oeuvre_id
            GROUP BY o.id, o.titre
            ORDER BY prets DESC, o.titre
            LIMIT %d
            SQL, $limite));
    }

    /** @return list<array{titre: string, support: string, exemplaires: int|string}> */
    public function jamaisEmpruntes(): array
    {
        return $this->db->fetchAllAssociative(<<<'SQL'
            SELECT o.titre, ed.support, COUNT(ex.id) AS exemplaires
            FROM edition ed
            JOIN oeuvre o ON o.id = ed.oeuvre_id
            JOIN exemplaire ex ON ex.edition_id = ed.id
            WHERE NOT EXISTS (
                SELECT 1 FROM pret p JOIN exemplaire e2 ON e2.id = p.exemplaire_id WHERE e2.edition_id = ed.id
            )
            GROUP BY ed.id, o.titre, ed.support
            ORDER BY o.titre
            SQL);
    }
}
