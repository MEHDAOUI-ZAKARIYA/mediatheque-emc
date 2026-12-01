<?php

namespace App\OpenLibrary;

/** Ce que renvoie Open Library pour un ISBN, nettoyé et sans rien d'obligatoire sauf le titre. */
final readonly class NoticeExterne
{
    /**
     * @param list<string> $auteurs
     */
    public function __construct(
        public string $titre,
        public array $auteurs,
        public ?string $editeur,
        public ?int $annee,
        public ?string $couvertureUrl,
    ) {
    }

    /** @return list<string> les informations qu'Open Library n'a pas fournies */
    public function manques(): array
    {
        return array_keys(array_filter([
            'auteurs' => [] === $this->auteurs,
            'éditeur' => null === $this->editeur,
            'année' => null === $this->annee,
            'couverture' => null === $this->couvertureUrl,
        ]));
    }
}
