<?php

namespace App\Tests\OpenLibrary;

use App\OpenLibrary\Isbn;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class IsbnTest extends TestCase
{
    #[DataProvider('valides')]
    public function testNormaliseVersIsbn13(string $saisie, string $attendu): void
    {
        self::assertSame($attendu, Isbn::normaliser($saisie));
    }

    /** @return iterable<string, array{string, string}> */
    public static function valides(): iterable
    {
        yield 'ISBN-13' => ['9780306406157', '9780306406157'];
        yield 'avec tirets et espaces' => [' 978-0-306-40615-7 ', '9780306406157'];
        yield 'ISBN-10 converti' => ['0306406152', '9780306406157'];
        yield 'ISBN-10 terminé par X' => ['080442957x', '9780804429573'];
    }

    #[DataProvider('invalides')]
    public function testRefuseLesIsbnInvalides(string $saisie): void
    {
        self::assertNull(Isbn::normaliser($saisie));
    }

    /** @return iterable<string, array{string}> */
    public static function invalides(): iterable
    {
        yield 'vide' => [''];
        yield 'clé ISBN-13 fausse' => ['9780306406158'];
        yield 'clé ISBN-10 fausse' => ['0306406153'];
        yield 'trop court' => ['97803064'];
        yield 'lettres' => ['abcdefghij'];
        yield 'injection' => ['9780306406157,ISBN:1'];
    }
}
