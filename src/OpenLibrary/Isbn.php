<?php

namespace App\OpenLibrary;

/** Normalise et contrôle un ISBN. Le catalogue stocke toujours l'ISBN-13, sans tirets. */
final class Isbn
{
    /** Retourne l'ISBN-13 ou null si le texte n'est pas un ISBN valide (longueur ou clé de contrôle). */
    public static function normaliser(string $saisie): ?string
    {
        $isbn = strtoupper(preg_replace('/[\s\-]/', '', $saisie) ?? '');

        if (1 === preg_match('/^\d{9}[\dX]$/', $isbn)) {
            return self::valideIsbn10($isbn) ? self::versIsbn13($isbn) : null;
        }

        return 1 === preg_match('/^\d{13}$/', $isbn) && self::valideIsbn13($isbn) ? $isbn : null;
    }

    private static function valideIsbn10(string $isbn): bool
    {
        $somme = 0;
        foreach (str_split($isbn) as $i => $caractere) {
            $somme += (10 - $i) * ('X' === $caractere ? 10 : (int) $caractere);
        }

        return 0 === $somme % 11;
    }

    private static function valideIsbn13(string $isbn): bool
    {
        $somme = 0;
        foreach (str_split($isbn) as $i => $chiffre) {
            $somme += (int) $chiffre * (0 === $i % 2 ? 1 : 3);
        }

        return 0 === $somme % 10;
    }

    private static function versIsbn13(string $isbn10): string
    {
        $base = '978'.substr($isbn10, 0, 9);
        $somme = 0;
        foreach (str_split($base) as $i => $chiffre) {
            $somme += (int) $chiffre * (0 === $i % 2 ? 1 : 3);
        }

        return $base.((10 - $somme % 10) % 10);
    }
}
