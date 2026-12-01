<?php

namespace App\Enum;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum MotifPenalite: string implements TranslatableInterface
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

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $this->libelle();
    }
}
