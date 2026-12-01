<?php

namespace App\Controller\Admin;

use App\Entity\Oeuvre;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;

/** @extends AbstractCrudController<Oeuvre> */
class OeuvreCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Oeuvre::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Œuvre')
            ->setEntityLabelInPlural('Œuvres')
            ->setDefaultSort(['titre' => 'ASC'])
            ->setSearchFields(['titre', 'auteurs.nom']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('titre');
        yield AssociationField::new('auteurs')->setFormTypeOption('by_reference', false)->autocomplete();
        yield IntegerField::new('anneeCreation', 'Année de création');
        yield TextareaField::new('description')->hideOnIndex();
    }
}
