<?php

namespace App\Enum;

enum RoleContribution: string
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
}
