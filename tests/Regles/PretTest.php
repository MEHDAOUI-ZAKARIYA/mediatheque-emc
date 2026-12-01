<?php

namespace App\Tests\Regles;

use App\Enum\StatutExemplaire;
use App\Exception\RegleMetierException;
use App\Service\Tarifs;

class PretTest extends ReglesTestCase
{
    public function testLaDureeDependDeLaFormule(): void
    {
        $pret = $this->prets->emprunter($this->adherent(), $this->exemplaire());

        self::assertSame('2026-03-16', $pret->getDateRetourPrevue()->format('Y-m-d'));
    }

    public function testLeNombreDePretsSimultanesEstLimite(): void
    {
        $adherent = $this->adherent();
        $this->prets->emprunter($adherent, $this->exemplaire());
        $this->prets->emprunter($adherent, $this->exemplaire());
        $troisieme = $this->exemplaire();

        $this->expectException(RegleMetierException::class);
        $this->prets->emprunter($adherent, $troisieme);
    }

    public function testSansAbonnementPasDePret(): void
    {
        $adherent = $this->adherent(abonne: false);
        $exemplaire = $this->exemplaire();

        $this->expectException(RegleMetierException::class);
        $this->prets->emprunter($adherent, $exemplaire);
    }

    public function testUnExemplaireDejaPreteNeSePretePas(): void
    {
        $exemplaire = $this->exemplaire();
        $this->prets->emprunter($this->adherent(), $exemplaire);
        $autre = $this->adherent();

        $this->expectException(RegleMetierException::class);
        $this->prets->emprunter($autre, $exemplaire);
    }

    public function testUnRetourALHeureNeCoutRien(): void
    {
        $pret = $this->prets->emprunter($this->adherent(), $this->exemplaire());
        static::mockTime('2026-03-16 18:00:00');
        $this->prets->retourner($pret, $this->centre);

        self::assertSame([], $this->penalites($pret));
        self::assertSame(StatutExemplaire::Disponible, $pret->getExemplaire()->getStatut());
    }

    public function testChaqueJourDeRetardEstFacture(): void
    {
        $pret = $this->prets->emprunter($this->adherent(), $this->exemplaire());
        static::mockTime('2026-03-19 09:00:00');
        $this->prets->retourner($pret, $this->centre);

        self::assertSame([['retard', 300]], $this->penalites($pret));
    }

    public function testLaPenaliteDeRetardEstPlafonnee(): void
    {
        self::assertSame(Tarifs::RETARD_PLAFOND, Tarifs::retard(new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-12-31')));
    }

    public function testUnExemplaireAbimeEstRetireEtFacture(): void
    {
        $pret = $this->prets->emprunter($this->adherent(), $this->exemplaire());
        $this->prets->retourner($pret, $this->centre, abime: true);

        self::assertSame(StatutExemplaire::Abime, $pret->getExemplaire()->getStatut());
        self::assertSame([['degradation', Tarifs::DEGRADATION]], $this->penalites($pret));
    }

    public function testUnExemplairePerduEstFacture(): void
    {
        $pret = $this->prets->emprunter($this->adherent(), $this->exemplaire());
        $this->prets->declarerPerdu($pret);

        self::assertSame(StatutExemplaire::Perdu, $pret->getExemplaire()->getStatut());
        self::assertNotNull($pret->getDateRetour());
        self::assertSame([['perte', Tarifs::PERTE]], $this->penalites($pret));
    }

    public function testLaProlongationAjouteUneDureeDeFormule(): void
    {
        $pret = $this->prets->emprunter($this->adherent(), $this->exemplaire());
        $this->prets->prolonger($pret);

        self::assertSame('2026-03-30', $pret->getDateRetourPrevue()->format('Y-m-d'));
        self::assertSame(1, $pret->getNbProlongations());
    }

    public function testLeNombreDeProlongationsEstLimite(): void
    {
        $pret = $this->prets->emprunter($this->adherent(), $this->exemplaire());
        $this->prets->prolonger($pret);

        $this->expectException(RegleMetierException::class);
        $this->prets->prolonger($pret);
    }

    public function testPasDeProlongationSiQuelquUnAttend(): void
    {
        $pret = $this->prets->emprunter($this->adherent(), $this->exemplaire());
        $this->reservations->reserver($this->adherent(), $this->edition, $this->centre);

        $this->expectExceptionMessage('un adhérent attend');
        $this->prets->prolonger($pret);
    }

    public function testPasDeProlongationEnRetard(): void
    {
        $pret = $this->prets->emprunter($this->adherent(), $this->exemplaire());
        static::mockTime('2026-03-20');

        $this->expectException(RegleMetierException::class);
        $this->prets->prolonger($pret);
    }
}
