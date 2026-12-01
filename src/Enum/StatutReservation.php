<?php

namespace App\Enum;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum StatutReservation: string implements TranslatableInterface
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

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $this->libelle();
    }
}
