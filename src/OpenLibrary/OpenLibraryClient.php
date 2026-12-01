<?php

namespace App\OpenLibrary;

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Interroge l'API « books » d'Open Library (gratuite, sans clé).
 * Une seule requête peut porter sur plusieurs ISBN : c'est ce qui rend l'import par lot économique.
 */
class OpenLibraryClient
{
    private const URL = 'https://openlibrary.org/api/books';
    private const ISBN_PAR_REQUETE = 20;

    public function __construct(private readonly HttpClientInterface $http)
    {
    }

    /**
     * @param list<string> $isbns des ISBN-13 déjà validés
     *
     * @return array<string, NoticeExterne> uniquement les ISBN trouvés, avec un titre
     *
     * @throws ServiceIndisponibleException
     */
    public function chercher(array $isbns): array
    {
        $trouvees = [];
        foreach (array_chunk($isbns, self::ISBN_PAR_REQUETE) as $groupe) {
            foreach ($this->requete($groupe) as $isbn => $donnees) {
                if (null !== ($notice = $this->notice($donnees))) {
                    $trouvees[$isbn] = $notice;
                }
            }
        }

        return $trouvees;
    }

    /**
     * @param list<string> $isbns
     *
     * @return array<string, mixed> les données brutes, indexées par ISBN
     */
    private function requete(array $isbns): array
    {
        try {
            $reponse = $this->http->request('GET', self::URL, [
                'query' => [
                    'bibkeys' => implode(',', array_map(static fn (string $i): string => 'ISBN:'.$i, $isbns)),
                    'format' => 'json',
                    'jscmd' => 'data',
                ],
                'timeout' => 10,
                'max_duration' => 20,
                'headers' => ['User-Agent' => 'mediatheque-pfe (projet etudiant)'],
            ]);
            $json = $reponse->toArray();
        } catch (ExceptionInterface $e) {
            throw new ServiceIndisponibleException('Open Library ne répond pas. Réessayez dans quelques minutes.', 0, $e);
        }

        $indexees = [];
        foreach ($json as $cle => $donnees) {
            if (\is_string($cle) && str_starts_with($cle, 'ISBN:') && \is_array($donnees)) {
                $indexees[substr($cle, 5)] = $donnees;
            }
        }

        return $indexees;
    }

    /** @param array<mixed> $d */
    private function notice(array $d): ?NoticeExterne
    {
        $titre = $this->texte($d['title'] ?? null, 255);
        if (null === $titre) {
            return null;
        }

        $auteurs = [];
        foreach (\is_array($d['authors'] ?? null) ? $d['authors'] : [] as $auteur) {
            if (null !== ($nom = $this->texte(\is_array($auteur) ? ($auteur['name'] ?? null) : null, 200))) {
                $auteurs[] = $nom;
            }
        }

        $editeurs = \is_array($d['publishers'] ?? null) ? $d['publishers'] : [];
        $editeur = $this->texte(\is_array($editeurs[0] ?? null) ? ($editeurs[0]['name'] ?? null) : null, 150);

        $annee = null;
        if (\is_string($d['publish_date'] ?? null) && 1 === preg_match('/\b(1[4-9]\d{2}|20\d{2})\b/', $d['publish_date'], $m)) {
            $annee = (int) $m[1];
        }

        return new NoticeExterne($titre, array_values(array_unique($auteurs)), $editeur, $annee, $this->couverture($d['cover'] ?? null));
    }

    /** La couverture sera affichée dans une page : seules les adresses https sont acceptées. */
    private function couverture(mixed $cover): ?string
    {
        if (!\is_array($cover)) {
            return null;
        }

        foreach (['medium', 'large', 'small'] as $taille) {
            $url = $cover[$taille] ?? null;
            if (\is_string($url) && \strlen($url) <= 500 && str_starts_with($url, 'https://') && false !== filter_var($url, \FILTER_VALIDATE_URL)) {
                return $url;
            }
        }

        return null;
    }

    private function texte(mixed $valeur, int $max): ?string
    {
        if (!\is_string($valeur)) {
            return null;
        }

        $valeur = trim($valeur);

        return '' === $valeur ? null : mb_substr($valeur, 0, $max);
    }
}
