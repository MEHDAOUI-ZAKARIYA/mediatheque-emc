<?php

namespace App\Controller\Admin;

use App\Entity\Exemplaire;
use App\Entity\Pret;
use App\Entity\Reservation;
use App\Entity\Utilisateur;
use App\Enum\StatutReservation;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function index(): Response
    {
        return $this->render('admin/accueil.html.twig', [
            'chiffres' => [
                'Exemplaires' => $this->em->getRepository(Exemplaire::class)->count(),
                'Comptes' => $this->em->getRepository(Utilisateur::class)->count(),
                'Prêts en cours' => $this->em->getRepository(Pret::class)->count(['dateRetour' => null]),
                'Réservations en attente' => $this->em->getRepository(Reservation::class)->count(['statut' => StatutReservation::EnAttente]),
            ],
        ]);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()->setTitle('Médiathèques');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Accueil', 'fa fa-home');

        yield MenuItem::section('Catalogue');
        yield MenuItem::linkTo(OeuvreCrudController::class, 'Œuvres', 'fa fa-book');
        yield MenuItem::linkTo(EditionCrudController::class, 'Éditions', 'fa fa-bookmark');
        yield MenuItem::linkToRoute('Import par ISBN', 'fa fa-cloud-arrow-down', 'admin_import_isbn');
        yield MenuItem::linkTo(ExemplaireCrudController::class, 'Exemplaires', 'fa fa-barcode');
        yield MenuItem::linkTo(PersonneCrudController::class, 'Auteurs et contributeurs', 'fa fa-pen');
        yield MenuItem::linkTo(ContributionCrudController::class, 'Contributions', 'fa fa-link');

        yield MenuItem::section('Adhérents');
        yield MenuItem::linkTo(UtilisateurCrudController::class, 'Adhérents et comptes', 'fa fa-users');
        yield MenuItem::linkTo(AbonnementCrudController::class, 'Abonnements', 'fa fa-id-card');

        yield MenuItem::section('Circulation');
        yield MenuItem::linkToRoute('Guichet', 'fa fa-cash-register', 'admin_guichet');
        yield MenuItem::linkTo(PretCrudController::class, 'Prêts', 'fa fa-right-left');
        yield MenuItem::linkTo(ReservationCrudController::class, 'Réservations', 'fa fa-clock');
        yield MenuItem::linkTo(PenaliteCrudController::class, 'Pénalités', 'fa fa-coins');
        yield MenuItem::linkTo(TransfertCrudController::class, 'Transferts', 'fa fa-truck');

        yield MenuItem::section('Pilotage');
        yield MenuItem::linkToRoute('Statistiques', 'fa fa-chart-column', 'admin_statistiques');
        yield MenuItem::linkToRoute('Catalogue public', 'fa fa-globe', 'app_catalogue');

        yield MenuItem::section('Configuration')->setPermission('ROLE_ADMIN');
        yield MenuItem::linkTo(SiteCrudController::class, 'Sites', 'fa fa-building')->setPermission('ROLE_ADMIN');
        yield MenuItem::linkTo(FormuleCrudController::class, 'Formules', 'fa fa-tags')->setPermission('ROLE_ADMIN');
    }
}
