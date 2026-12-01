<?php

namespace App\Controller\Admin;

use App\Entity\Exemplaire;
use App\Enum\StatutExemplaire;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<Exemplaire> */
class ExemplaireCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Exemplaire::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Exemplaire')
            ->setEntityLabelInPlural('Exemplaires')
            ->setDefaultSort(['codeBarres' => 'ASC'])
            ->setSearchFields(['codeBarres', 'edition.oeuvre.titre']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('codeBarres', 'Code-barres');
        yield AssociationField::new('edition', 'Édition')->autocomplete();
        yield AssociationField::new('siteRattachement', 'Site de rattachement');
        yield AssociationField::new('siteActuel', 'Site actuel')->hideWhenUpdating();
        yield ChoiceField::new('statut', 'Statut')->setChoices(StatutExemplaire::cases())->hideOnForm();
    }
}
