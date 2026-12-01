<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_CLASS)]
class SansChevauchement extends Constraint
{
    public string $message = 'Cet adhérent a déjà un abonnement sur cette période.';

    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}
