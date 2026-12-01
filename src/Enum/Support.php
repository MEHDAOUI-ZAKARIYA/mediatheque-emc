<?php

namespace App\Enum;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum Support: string implements TranslatableInterface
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

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $this->libelle();
    }
}
