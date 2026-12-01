<?php

namespace App\Validator;

use App\Entity\Abonnement;
use App\Repository\AbonnementRepository;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class SansChevauchementValidator extends ConstraintValidator
{
    public function __construct(private readonly AbonnementRepository $abonnements)
    {
    }

    /** @param SansChevauchement $constraint */
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$value instanceof Abonnement || !$value->getUtilisateur() || !$value->getDateDebut() || !$value->getDateFin()) {
            return;
        }

        if ($this->abonnements->chevauche($value)) {
            $this->context->buildViolation($constraint->message)->atPath('dateDebut')->addViolation();
        }
    }
}
