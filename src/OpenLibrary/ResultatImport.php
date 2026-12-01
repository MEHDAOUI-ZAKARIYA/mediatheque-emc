<?php

namespace App\OpenLibrary;

/** Issue de l'import d'un ISBN, affichée au bibliothécaire. */
final readonly class ResultatImport
{
    public const CREE = 'créé';
    public const EXISTANT = 'déjà au catalogue';
    public const INTROUVABLE = 'introuvable';
    public const INVALIDE = 'ISBN invalide';

    /**
     * @param list<string> $manques
     */
    public function __construct(
        public string $saisie,
        public string $statut,
        public ?string $titre = null,
        public array $manques = [],
        public ?int $editionId = null,
    ) {
    }

    public function reussi(): bool
    {
        return self::CREE === $this->statut;
    }
}
