<?php

namespace App\Controller\Admin;

use App\Enum\Support;
use App\OpenLibrary\ImportService;
use App\OpenLibrary\ServiceIndisponibleException;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Création de fiches à partir d'ISBN : un seul, ou une liste (un ISBN par ligne). */
#[IsGranted('ROLE_BIBLIOTHECAIRE')]
class ImportController extends AbstractController
{
    #[AdminRoute(path: '/import-isbn', name: 'import_isbn', options: ['methods' => ['GET', 'POST']])]
    public function index(Request $request, ImportService $import): Response
    {
        $resultats = null;
        $saisie = '';
        $support = Support::Livre;

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('import', $request->request->getString('_token'))) {
                throw $this->createAccessDeniedException();
            }

            $saisie = mb_substr($request->request->getString('isbns'), 0, 5000);
            $support = Support::tryFrom($request->request->getString('support')) ?? Support::Livre;
            $isbns = preg_split('/[\s,;]+/', $saisie, -1, \PREG_SPLIT_NO_EMPTY) ?: [];

            try {
                if ([] === $isbns) {
                    $this->addFlash('danger', 'Saisissez au moins un ISBN.');
                } else {
                    $resultats = $import->importer($isbns, $support);
                }
            } catch (\InvalidArgumentException|ServiceIndisponibleException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->render('admin/import.html.twig', [
            'resultats' => $resultats,
            'saisie' => $saisie,
            'support' => $support,
            'supports' => Support::cases(),
            'max' => ImportService::MAX_PAR_LOT,
        ]);
    }
}
