<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecuriteController extends AbstractController
{
    #[Route('/', name: 'app_accueil')]
    public function accueil(): Response
    {
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_connexion');
        }

        if ($this->isGranted('ROLE_BIBLIOTHECAIRE')) {
            return $this->redirectToRoute('admin');
        }

        return $this->render('security/accueil.html.twig');
    }

    #[Route('/connexion', name: 'app_connexion')]
    public function connexion(AuthenticationUtils $authentification): Response
    {
        return $this->render('security/connexion.html.twig', [
            'dernier_email' => $authentification->getLastUsername(),
            'erreur' => $authentification->getLastAuthenticationError(),
        ]);
    }

    #[Route('/deconnexion', name: 'app_deconnexion')]
    public function deconnexion(): never
    {
        throw new \LogicException('Cette route est interceptée par le pare-feu de sécurité.');
    }
}
