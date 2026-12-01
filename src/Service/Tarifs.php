<?php

namespace App\Service;

/** Barème et délais (voir docs/DECISIONS.md). Montants en centimes. */
final class Tarifs
{
    public const RETARD_PAR_JOUR = 100;
    public const RETARD_PLAFOND = 5000;
    public const PERTE = 15000;
    public const DEGRADATION = 5000;
    public const JOURS_MISE_DE_COTE = 5;

    public static function retard(\DateTimeImmutable $prevu, \DateTimeImmutable $retour): int
    {
        $jours = (int) $prevu->setTime(0, 0)->diff($retour->setTime(0, 0))->format('%r%a');

        return min(max(0, $jours) * self::RETARD_PAR_JOUR, self::RETARD_PLAFOND);
    }
}
