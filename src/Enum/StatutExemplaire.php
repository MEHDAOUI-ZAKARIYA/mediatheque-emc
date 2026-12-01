<?php

namespace App\Enum;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum StatutExemplaire: string implements TranslatableInterface
{
    case Disponible = 'disponible';
    case Emprunte = 'emprunte';
    case MisDeCote = 'mis_de_cote';
    case EnTransfert = 'en_transfert';
    case Abime = 'abime';
    case Perdu = 'perdu';

    public function libelle(): string
    {
        return match ($this) {
            self::Disponible => 'Disponible',
            self::Emprunte => 'Emprunté',
            self::MisDeCote => 'Mis de côté',
            self::EnTransfert => 'En transfert',
            self::Abime => 'Abîmé',
            self::Perdu => 'Perdu',
        };
    }

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $this->libelle();
    }
}
