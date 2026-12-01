<?php

namespace App\Controller\Admin;

use App\Entity\Contribution;
use App\Enum\RoleContribution;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;

/** @extends AbstractCrudController<Contribution> */
class ContributionCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Contribution::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Contribution')
            ->setEntityLabelInPlural('Contributions');
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('edition', 'Édition')->autocomplete();
        yield AssociationField::new('personne')->autocomplete();
        yield ChoiceField::new('role', 'Rôle')->setChoices(RoleContribution::cases());
    }
}
