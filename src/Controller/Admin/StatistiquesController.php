<?php

namespace App\Controller\Admin;

use App\Service\Statistiques;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_BIBLIOTHECAIRE')]
class StatistiquesController extends AbstractController
{
    #[AdminRoute(path: '/statistiques', name: 'statistiques')]
    public function index(Statistiques $statistiques): Response
    {
        return $this->render('admin/statistiques.html.twig', [
            'rotation' => $statistiques->rotation(),
            'plus' => $statistiques->plusEmpruntes(),
            'jamais' => $statistiques->jamaisEmpruntes(),
        ]);
    }
}
