<?php

namespace App\Enum;

enum MotifPenalite: string
{
    case Retard = 'retard';
    case Perte = 'perte';
    case Degradation = 'degradation';

    public function libelle(): string
    {
        return match ($this) {
            self::Retard => 'Retard',
            self::Perte => 'Perte',
            self::Degradation => 'Dégradation',
        };
    }
}
