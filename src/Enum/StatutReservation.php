<?php

namespace App\Enum;

enum StatutReservation: string
{
    case EnAttente = 'en_attente';
    case Disponible = 'disponible';
    case Honoree = 'honoree';
    case Annulee = 'annulee';
    case Expiree = 'expiree';

    public function libelle(): string
    {
        return match ($this) {
            self::EnAttente => 'En attente',
            self::Disponible => 'Disponible',
            self::Honoree => 'Honorée',
            self::Annulee => 'Annulée',
            self::Expiree => 'Expirée',
        };
    }
}
