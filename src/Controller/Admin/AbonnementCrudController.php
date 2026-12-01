<?php

namespace App\Controller\Admin;

use App\Entity\Abonnement;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;

/** @extends AbstractCrudController<Abonnement> */
class AbonnementCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Abonnement::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Abonnement')
            ->setEntityLabelInPlural('Abonnements')
            ->setDefaultSort(['dateDebut' => 'DESC'])
            ->setSearchFields(['utilisateur.nom', 'utilisateur.email']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('utilisateur', 'Adhérent')->autocomplete();
        yield AssociationField::new('formule');
        yield DateField::new('dateDebut', 'Début');
        yield DateField::new('dateFin', 'Fin');
    }
}
