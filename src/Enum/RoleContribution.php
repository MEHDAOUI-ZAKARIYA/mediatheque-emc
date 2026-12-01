<?php

namespace App\Enum;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum RoleContribution: string implements TranslatableInterface
{
    case Traducteur = 'traducteur';
    case Illustrateur = 'illustrateur';
    case Realisateur = 'realisateur';

    public function libelle(): string
    {
        return match ($this) {
            self::Traducteur => 'Traducteur',
            self::Illustrateur => 'Illustrateur',
            self::Realisateur => 'Réalisateur',
        };
    }

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $this->libelle();
    }
}
