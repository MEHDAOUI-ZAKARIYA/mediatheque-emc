<?php

namespace App\Tests\OpenLibrary;

use App\Entity\Edition;
use App\Entity\Oeuvre;
use App\Entity\Personne;
use App\Enum\Support;
use App\OpenLibrary\ImportService;
use App\OpenLibrary\OpenLibraryClient;
use App\OpenLibrary\ResultatImport;
use App\OpenLibrary\ServiceIndisponibleException;
use App\Tests\Regles\ReglesTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class ImportServiceTest extends ReglesTestCase
{
    private const ISBN_A = '9780306406157';
    private const ISBN_B = '9780804429573';

    private int $appels = 0;

    public function testUneFicheEstCreeeAvecSesAuteursEtSonEdition(): void
    {
        $resultats = $this->importer(['0306406152'], [self::ISBN_A => $this->notice('Titre importé', ['Jean Pierre Dupont'])]);

        self::assertSame(ResultatImport::CREE, $resultats[0]->statut);
        $edition = $this->em->getRepository(Edition::class)->findOneBy(['isbn' => self::ISBN_A]);
        self::assertSame('Titre importé', $edition->getOeuvre()->getTitre());
        self::assertSame(Support::Dvd, $edition->getSupport());
        self::assertSame('Gallimard', $edition->getEditeur());
        self::assertSame(1995, $edition->getAnneePublication());
        $auteur = $edition->getOeuvre()->getAuteurs()->first();
        self::assertSame('Jean Pierre', $auteur->getPrenom());
        self::assertSame('Dupont', $auteur->getNom());
    }

    public function testUneFicheExistanteNEstJamaisModifieeNiRequetee(): void
    {
        $this->edition->setIsbn(self::ISBN_A);
        $this->em->flush();

        $resultats = $this->importer([self::ISBN_A], [self::ISBN_A => $this->notice('Titre différent', ['Autre Auteur'])]);

        self::assertSame(ResultatImport::EXISTANT, $resultats[0]->statut);
        self::assertSame('Document de test', $this->edition->getOeuvre()->getTitre());
        self::assertSame(0, $this->appels, 'Aucune requête pour un ISBN déjà au catalogue.');
    }

    public function testLaMemeOeuvreRecoitUneSecondeEdition(): void
    {
        $this->importer([self::ISBN_A], [self::ISBN_A => $this->notice('Les Misérables', ['Victor Hugo'])]);
        $this->importer([self::ISBN_B], [self::ISBN_B => $this->notice('Les Misérables', ['Victor Hugo'])]);

        self::assertCount(1, $this->em->getRepository(Oeuvre::class)->findBy(['titre' => 'Les Misérables']));
        self::assertCount(1, $this->em->getRepository(Personne::class)->findBy(['nom' => 'Hugo', 'prenom' => 'Victor']));
        self::assertNotNull($this->em->getRepository(Edition::class)->findOneBy(['isbn' => self::ISBN_B]));
    }

    public function testUnMemeTitreAvecUnAutreAuteurResteUneAutreOeuvre(): void
    {
        $this->importer([self::ISBN_A], [self::ISBN_A => $this->notice('Récit', ['Premier Auteur'])]);
        $this->importer([self::ISBN_B], [self::ISBN_B => $this->notice('Récit', ['Second Auteur'])]);

        self::assertCount(2, $this->em->getRepository(Oeuvre::class)->findBy(['titre' => 'Récit']));
    }

    public function testDesDonneesIncompletesSontSignaleesSansBloquer(): void
    {
        $resultats = $this->importer([self::ISBN_A], [self::ISBN_A => ['title' => 'Titre seul']]);

        self::assertSame(ResultatImport::CREE, $resultats[0]->statut);
        self::assertSame(['auteurs', 'éditeur', 'année', 'couverture'], $resultats[0]->manques);
        $edition = $this->em->getRepository(Edition::class)->findOneBy(['isbn' => self::ISBN_A]);
        self::assertNull($edition->getEditeur());
        self::assertCount(0, $edition->getOeuvre()->getAuteurs());
    }

    public function testUnLotMelangeDonneUnResultatParIsbn(): void
    {
        $this->edition->setIsbn(self::ISBN_B);
        $this->em->flush();

        $resultats = $this->importer(
            ['n\'importe quoi', self::ISBN_A, self::ISBN_A, self::ISBN_B, '9780000000002'],
            [self::ISBN_A => $this->notice('Nouveau', ['A B'])],
        );

        self::assertSame(
            [ResultatImport::INVALIDE, ResultatImport::CREE, ResultatImport::EXISTANT, ResultatImport::INTROUVABLE],
            array_map(static fn (ResultatImport $r): string => $r->statut, $resultats),
            'Un ISBN répété dans le lot n\'est traité qu\'une fois.',
        );
        self::assertSame(1, $this->appels, 'Une seule requête pour tout le lot.');
    }

    public function testUnLotTropGrosEstRefuse(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->importer(array_fill(0, ImportService::MAX_PAR_LOT + 1, self::ISBN_A), []);
    }

    public function testSiOpenLibraryEstHorsLigneRienNEstCree(): void
    {
        $avant = $this->em->getRepository(Edition::class)->count();
        $service = new ImportService($this->em, new OpenLibraryClient(new MockHttpClient(new MockResponse('', ['http_code' => 500]))));

        try {
            $service->importer([self::ISBN_A], Support::Livre);
            self::fail('Une erreur était attendue.');
        } catch (ServiceIndisponibleException) {
            self::assertSame($avant, $this->em->getRepository(Edition::class)->count());
        }
    }

    /**
     * @param list<string>         $saisies
     * @param array<string, mixed> $reponses données d'Open Library par ISBN-13
     *
     * @return list<ResultatImport>
     */
    private function importer(array $saisies, array $reponses): array
    {
        $http = new MockHttpClient(function () use ($reponses): MockResponse {
            ++$this->appels;
            $json = [];
            foreach ($reponses as $isbn => $donnees) {
                $json['ISBN:'.$isbn] = $donnees;
            }

            return new MockResponse(json_encode($json, \JSON_THROW_ON_ERROR | \JSON_FORCE_OBJECT));
        });

        return (new ImportService($this->em, new OpenLibraryClient($http)))->importer($saisies, Support::Dvd);
    }

    /**
     * @param list<string> $auteurs
     *
     * @return array<string, mixed>
     */
    private function notice(string $titre, array $auteurs): array
    {
        return [
            'title' => $titre,
            'authors' => array_map(static fn (string $nom): array => ['name' => $nom], $auteurs),
            'publishers' => [['name' => 'Gallimard']],
            'publish_date' => '1995',
            'cover' => ['medium' => 'https://covers.openlibrary.org/b/id/9-M.jpg'],
        ];
    }
}
