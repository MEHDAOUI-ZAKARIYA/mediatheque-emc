<?php

namespace App\Tests\Regles;

use App\Service\Statistiques;

class StatistiquesTest extends ReglesTestCase
{
    public function testUnDocumentCesseDEtreJamaisEmprunteApresUnPret(): void
    {
        $statistiques = static::getContainer()->get(Statistiques::class);
        $exemplaire = $this->exemplaire();
        $titres = static fn (): array => array_column($statistiques->jamaisEmpruntes(), 'titre');

        self::assertContains('Document de test', $titres());

        $this->prets->emprunter($this->adherent(), $exemplaire);
        $this->em->flush();

        self::assertNotContains('Document de test', $titres());
    }
}
