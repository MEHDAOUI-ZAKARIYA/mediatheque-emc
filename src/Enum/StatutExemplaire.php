<?php

namespace App\Enum;

enum StatutExemplaire: string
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
}
