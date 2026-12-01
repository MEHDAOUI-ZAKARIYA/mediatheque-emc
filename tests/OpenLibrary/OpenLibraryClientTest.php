<?php

namespace App\Tests\OpenLibrary;

use App\OpenLibrary\OpenLibraryClient;
use App\OpenLibrary\ServiceIndisponibleException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/** Les réponses imitent le format de l'API « books » (jscmd=data) d'Open Library. */
class OpenLibraryClientTest extends TestCase
{
    public function testLaReponseEstConvertieEnNotice(): void
    {
        $client = new OpenLibraryClient(new MockHttpClient(new MockResponse(json_encode([
            'ISBN:9780306406157' => [
                'title' => '  Les Misérables ',
                'authors' => [['name' => 'Victor Hugo', 'url' => 'https://openlibrary.org/authors/OL1A'], ['name' => 'Victor Hugo']],
                'publishers' => [['name' => 'Gallimard'], ['name' => 'Autre']],
                'publish_date' => 'March 3, 1995',
                'cover' => ['small' => 'https://covers.openlibrary.org/b/id/1-S.jpg', 'medium' => 'https://covers.openlibrary.org/b/id/1-M.jpg'],
            ],
        ], \JSON_THROW_ON_ERROR))));

        $notice = $client->chercher(['9780306406157'])['9780306406157'];

        self::assertSame('Les Misérables', $notice->titre);
        self::assertSame(['Victor Hugo'], $notice->auteurs, 'Un auteur cité deux fois n\'est gardé qu\'une fois.');
        self::assertSame('Gallimard', $notice->editeur);
        self::assertSame(1995, $notice->annee);
        self::assertSame('https://covers.openlibrary.org/b/id/1-M.jpg', $notice->couvertureUrl);
        self::assertSame([], $notice->manques());
    }

    public function testUneReponseIncompleteDonneUneNoticeAvecDesManques(): void
    {
        $client = $this->clientRepondant(['ISBN:9780306406157' => ['title' => 'Titre seul']]);

        $notice = $client->chercher(['9780306406157'])['9780306406157'];

        self::assertSame(['auteurs', 'éditeur', 'année', 'couverture'], $notice->manques());
    }

    public function testUnIsbnInconnuNEstPasRetourne(): void
    {
        // Open Library répond {} pour un ISBN qu'elle ne connaît pas
        self::assertSame([], $this->clientRepondant([])->chercher(['9780306406157']));
    }

    public function testUneNoticeSansTitreEstIgnoree(): void
    {
        $client = $this->clientRepondant(['ISBN:9780306406157' => ['authors' => [['name' => 'X Y']]], 'ISBN:9780804429573' => ['title' => '   ']]);

        self::assertSame([], $client->chercher(['9780306406157', '9780804429573']));
    }

    public function testUneCouvertureNonHttpsEstRefusee(): void
    {
        $client = $this->clientRepondant(['ISBN:9780306406157' => [
            'title' => 'T',
            'cover' => ['medium' => 'http://exemple.test/a.jpg', 'large' => 'javascript:alert(1)', 'small' => 'data:text/html,x'],
        ]]);

        self::assertNull($client->chercher(['9780306406157'])['9780306406157']->couvertureUrl);
    }

    public function testLesRequetesPortentSurVingtIsbnAuPlus(): void
    {
        $requetes = [];
        $http = new MockHttpClient(function (string $methode, string $url) use (&$requetes): MockResponse {
            $requetes[] = $url;

            return new MockResponse('{}');
        });
        $isbns = array_map(static fn (int $i): string => sprintf('978000000%04d', $i), range(1, 45));

        (new OpenLibraryClient($http))->chercher($isbns);

        self::assertCount(3, $requetes);
        self::assertStringContainsString('ISBN:9780000000001%2CISBN:9780000000002', $requetes[0]);
        self::assertStringContainsString('jscmd=data', $requetes[0]);
    }

    public function testUnServiceHorsLigneLeveUneErreurClaire(): void
    {
        $client = new OpenLibraryClient(new MockHttpClient(new MockResponse('', ['http_code' => 503])));

        $this->expectException(ServiceIndisponibleException::class);
        $client->chercher(['9780306406157']);
    }

    public function testUneReponseNonJsonLeveUneErreurClaire(): void
    {
        $client = new OpenLibraryClient(new MockHttpClient(new MockResponse('<html>maintenance</html>')));

        $this->expectException(ServiceIndisponibleException::class);
        $client->chercher(['9780306406157']);
    }

    public function testUneCoupureReseauLeveUneErreurClaire(): void
    {
        $client = new OpenLibraryClient(new MockHttpClient(new MockResponse('', ['error' => 'connexion coupée'])));

        $this->expectException(ServiceIndisponibleException::class);
        $client->chercher(['9780306406157']);
    }

    /** @param array<string, mixed> $json */
    private function clientRepondant(array $json): OpenLibraryClient
    {
        return new OpenLibraryClient(new MockHttpClient(new MockResponse(json_encode($json, \JSON_THROW_ON_ERROR | \JSON_FORCE_OBJECT))));
    }
}
