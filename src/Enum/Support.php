<?php

namespace App\Enum;

enum Support: string
{
    case Livre = 'livre';
    case Bd = 'bd';
    case Dvd = 'dvd';

    public function libelle(): string
    {
        return match ($this) {
            self::Livre => 'Livre',
            self::Bd => 'Bande dessinée',
            self::Dvd => 'DVD',
        };
    }
}
