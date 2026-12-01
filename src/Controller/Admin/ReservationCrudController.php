<?php

namespace App\Controller\Admin;

use App\Entity\Reservation;
use App\Enum\StatutReservation;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;

/** @extends AbstractCrudController<Reservation> */
class ReservationCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Reservation::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Réservation')
            ->setEntityLabelInPlural('Réservations')
            ->setDefaultSort(['creeLe' => 'ASC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->disable(Action::NEW, Action::EDIT, Action::DELETE, Action::BATCH_DELETE);
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('utilisateur', 'Adhérent');
        yield AssociationField::new('edition', 'Édition');
        yield AssociationField::new('siteRetrait', 'Site de retrait');
        yield AssociationField::new('exemplaire');
        yield DateTimeField::new('creeLe', 'Créée le');
        yield ChoiceField::new('statut', 'Statut')->setChoices(StatutReservation::cases());
        yield DateTimeField::new('expireLe', 'Expire le');
    }
}
