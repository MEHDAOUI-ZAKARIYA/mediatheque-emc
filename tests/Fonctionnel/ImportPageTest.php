<?php

namespace App\Tests\Fonctionnel;

use App\Entity\Utilisateur;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Nécessite la base de test chargée avec app:charger-demo. Aucun appel réseau : seuls des ISBN invalides sont saisis. */
class ImportPageTest extends WebTestCase
{
    public function testLeBibliothecaireVoitLaPageDImport(): void
    {
        $client = $this->connecte('biblio@demo.test');
        $client->request('GET', '/admin/import-isbn');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('textarea[name=isbns]');
    }

    public function testUnAdherentNAccedePasALImport(): void
    {
        $client = $this->connecte('adherent1@demo.test');
        $client->request('GET', '/admin/import-isbn');

        self::assertResponseStatusCodeSame(403);
    }

    public function testUnIsbnInvalideEstSignaleSansAppelExterne(): void
    {
        $client = $this->connecte('biblio@demo.test');
        $client->request('GET', '/admin/import-isbn');
        $client->submitForm('Importer', ['isbns' => "123\n9780306406158"]);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('table', 'ISBN invalide');
    }

    public function testUneSaisieVideEstRefusee(): void
    {
        $client = $this->connecte('biblio@demo.test');
        $client->request('GET', '/admin/import-isbn');
        $client->submitForm('Importer', ['isbns' => '  ']);

        self::assertSelectorTextContains('body', 'au moins un ISBN');
    }

    public function testSansJetonCsrfLaSaisieEstRefusee(): void
    {
        $client = $this->connecte('biblio@demo.test');
        $client->request('POST', '/admin/import-isbn', ['isbns' => '9780306406157']);

        self::assertResponseStatusCodeSame(403);
    }

    private function connecte(string $email): KernelBrowser
    {
        $client = static::createClient();

        return $client->loginUser(static::getContainer()->get('doctrine')->getRepository(Utilisateur::class)->findOneBy(['email' => $email]));
    }
}
