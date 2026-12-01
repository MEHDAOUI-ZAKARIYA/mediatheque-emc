<?php

namespace App\Controller\Admin;

use App\Entity\Edition;
use App\Enum\Support;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;

/** @extends AbstractCrudController<Edition> */
class EditionCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Edition::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Édition')
            ->setEntityLabelInPlural('Éditions')
            ->setSearchFields(['oeuvre.titre', 'isbn', 'editeur']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('oeuvre', 'Œuvre')->autocomplete();
        yield ChoiceField::new('support', 'Support')->setChoices(Support::cases());
        yield TextField::new('isbn', 'ISBN');
        yield TextField::new('editeur', 'Éditeur');
        yield IntegerField::new('anneePublication', 'Année de publication')->setThousandsSeparator('');
        yield TextField::new('langue')->hideOnIndex();
        yield UrlField::new('couvertureUrl', 'Couverture (URL)')->hideOnIndex();
    }
}
