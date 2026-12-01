<?php

namespace App\Tests\Fonctionnel;

use App\Entity\Utilisateur;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Nécessite la base de test chargée avec app:charger-demo. */
class AccesBackOfficeTest extends WebTestCase
{
    public function testUnVisiteurEstRenvoyeVersLaConnexion(): void
    {
        $client = static::createClient();
        $client->request('GET', '/admin');

        self::assertResponseRedirects('http://localhost/connexion');
    }

    public function testLaConnexionOuvreLeBackOffice(): void
    {
        $client = static::createClient();
        $client->request('GET', '/connexion');
        $client->submitForm('Se connecter', ['_username' => 'biblio@demo.test', '_password' => 'demo1234']);
        $client->followRedirect();

        self::assertResponseRedirects('/admin');
    }

    public function testUnAdherentNAccedePasAuBackOffice(): void
    {
        $client = $this->clientConnecte('adherent1@demo.test');
        $client->request('GET', '/admin');

        self::assertResponseStatusCodeSame(403);
    }

    public function testLeBibliothecaireNAccedePasALaConfiguration(): void
    {
        $client = $this->clientConnecte('biblio@demo.test');
        $client->request('GET', '/admin/formule');

        self::assertResponseStatusCodeSame(403);
    }

    public function testLeBibliothecaireNeModifiePasLeCompteAdministrateur(): void
    {
        $client = $this->clientConnecte('biblio@demo.test');
        $client->request('GET', sprintf('/admin/utilisateur/%d/edit', $this->utilisateur('admin@demo.test')->getId()));

        self::assertResponseStatusCodeSame(403);
    }

    public function testUnCompteCreeParLeBibliothecaireEstUnAdherent(): void
    {
        $client = $this->clientConnecte('biblio@demo.test');
        $email = sprintf('test-%s@demo.test', bin2hex(random_bytes(4)));
        $crawler = $client->request('GET', '/admin/utilisateur/new');
        $client->submit($crawler->filter('#new-Utilisateur-form')->form([
            'Utilisateur[prenom]' => 'Test',
            'Utilisateur[nom]' => 'Adhérent',
            'Utilisateur[email]' => $email,
            'Utilisateur[motDePasseEnClair]' => 'secret-de-test',
        ]));

        self::assertResponseRedirects();
        $compte = $this->utilisateur($email);
        self::assertSame(['ROLE_ADHERENT', 'ROLE_USER'], $compte->getRoles());
        self::assertNotSame('secret-de-test', $compte->getPassword());

        $manager = static::getContainer()->get('doctrine')->getManager();
        $manager->remove($compte);
        $manager->flush();
    }

    public function testLesStatutsSontAffichesEnFrancais(): void
    {
        $client = $this->clientConnecte('biblio@demo.test');
        $client->request('GET', '/admin/exemplaire');

        self::assertSelectorTextContains('table', 'Emprunté');
    }

    #[DataProvider('pages')]
    public function testLesPagesDuBackOfficeSAffichent(string $url): void
    {
        $client = $this->clientConnecte('admin@demo.test');
        $client->request('GET', $url);

        self::assertResponseIsSuccessful();
    }

    /** @return iterable<string, array{string}> */
    public static function pages(): iterable
    {
        yield 'accueil' => ['/admin'];

        foreach (['oeuvre', 'edition', 'exemplaire', 'personne', 'contribution', 'utilisateur', 'abonnement', 'site', 'formule'] as $nom) {
            yield "liste $nom" => ["/admin/$nom"];
            yield "création $nom" => ["/admin/$nom/new"];
        }

        yield 'guichet' => ['/admin/guichet'];

        foreach (['pret', 'reservation', 'penalite', 'transfert'] as $nom) {
            yield "liste $nom" => ["/admin/$nom"];
        }
    }

    private function clientConnecte(string $email): KernelBrowser
    {
        $client = static::createClient();

        return $client->loginUser($this->utilisateur($email));
    }

    private function utilisateur(string $email): Utilisateur
    {
        $utilisateur = static::getContainer()->get('doctrine')->getRepository(Utilisateur::class)->findOneBy(['email' => $email]);
        self::assertNotNull($utilisateur, 'Chargez les données de démonstration dans la base de test.');

        return $utilisateur;
    }
}
