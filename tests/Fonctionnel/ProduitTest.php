<?php

namespace App\Tests\Fonctionnel;

use App\Entity\Pret;
use App\Entity\Utilisateur;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Nécessite la base de test chargée avec app:charger-demo. */
class ProduitTest extends WebTestCase
{
    public function testLeCatalogueEstPublicEtSeCherche(): void
    {
        $client = static::createClient();
        $client->request('GET', '/catalogue?q=hugo+mis%C3%A9rables');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('table', 'Les Misérables');
        self::assertSelectorTextNotContains('table', 'Notre-Dame de Paris');

        $client->clickLink('Les Misérables');
        self::assertSelectorTextContains('body', 'Connectez-vous');
    }

    public function testDesParametresInvalidesNeCassentPasLeCatalogue(): void
    {
        $client = static::createClient();
        $client->request('GET', '/catalogue?q[]=x&support=cassette&page=-3');

        self::assertResponseIsSuccessful();
    }

    public function testLEspaceAdherentExigeUneConnexion(): void
    {
        $client = static::createClient();
        $client->request('GET', '/mon-espace');

        self::assertResponseRedirects('http://localhost/connexion');
    }

    public function testLAdherentVoitSonEspace(): void
    {
        $client = $this->connecte('adherent1@demo.test');
        $client->request('GET', '/mon-espace');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Prêts en cours');
    }

    public function testUnAdherentNeProlongePasLePretDUnAutre(): void
    {
        $client = $this->connecte('adherent1@demo.test');
        $crawler = $client->request('GET', '/mon-espace');
        $jeton = $crawler->filter('input[name=_token]')->first()->attr('value');

        $autre = static::getContainer()->get('doctrine')->getRepository(Utilisateur::class)->findOneBy(['email' => 'adherent2@demo.test']);
        $pret = static::getContainer()->get('doctrine')->getRepository(Pret::class)->findOneBy(['utilisateur' => $autre, 'dateRetour' => null]);
        $client->request('POST', '/mon-espace/prolonger/'.$pret->getId(), ['_token' => $jeton]);

        self::assertResponseStatusCodeSame(404);
    }

    public function testLeBibliothecaireVoitLesStatistiques(): void
    {
        $client = $this->connecte('biblio@demo.test');
        $client->request('GET', '/admin/statistiques');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Documents jamais empruntés');
    }

    public function testUnAdherentNeVoitPasLesStatistiques(): void
    {
        $client = $this->connecte('adherent1@demo.test');
        $client->request('GET', '/admin/statistiques');

        self::assertResponseStatusCodeSame(403);
    }

    private function connecte(string $email): KernelBrowser
    {
        $client = static::createClient();

        return $client->loginUser(static::getContainer()->get('doctrine')->getRepository(Utilisateur::class)->findOneBy(['email' => $email]));
    }
}
