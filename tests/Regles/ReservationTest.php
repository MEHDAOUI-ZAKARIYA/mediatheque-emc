<?php

namespace App\Tests\Regles;

use App\Entity\Abonnement;
use App\Entity\Transfert;
use App\Enum\StatutExemplaire;
use App\Enum\StatutReservation;
use App\Exception\RegleMetierException;

class ReservationTest extends ReglesTestCase
{
    public function testLePremierReservantEstServiAuRetour(): void
    {
        $exemplaire = $this->exemplaire();
        $pret = $this->prets->emprunter($this->adherent(), $exemplaire);
        $premier = $this->reservations->reserver($this->adherent(), $this->edition, $this->centre);
        static::mockTime('2026-03-03');
        $second = $this->reservations->reserver($this->adherent(), $this->edition, $this->centre);

        $this->prets->retourner($pret, $this->centre);

        self::assertSame(StatutReservation::Disponible, $premier->getStatut());
        self::assertSame(StatutReservation::EnAttente, $second->getStatut());
        self::assertSame(StatutExemplaire::MisDeCote, $exemplaire->getStatut());
        self::assertSame('2026-03-08', $premier->getExpireLe()->format('Y-m-d'));
    }

    public function testUnExemplaireMisDeCoteNeSePreteQuASonReservant(): void
    {
        $exemplaire = $this->exemplaire();
        $reservant = $this->adherent();
        $this->reservations->reserver($reservant, $this->edition, $this->centre);
        $autre = $this->adherent();

        try {
            $this->prets->emprunter($autre, $exemplaire);
            self::fail('Le prêt aurait dû être refusé.');
        } catch (RegleMetierException $e) {
            self::assertStringContainsString('mis de côté', $e->getMessage());
        }
    }

    public function testLeReservantEmprunteEtLaReservationEstHonoree(): void
    {
        $exemplaire = $this->exemplaire();
        $reservant = $this->adherent();
        $reservation = $this->reservations->reserver($reservant, $this->edition, $this->centre);

        $this->prets->emprunter($reservant, $exemplaire);

        self::assertSame(StatutReservation::Honoree, $reservation->getStatut());
    }

    public function testUneMiseDeCoteExpireeSertLeSuivant(): void
    {
        $this->exemplaire();
        $premier = $this->reservations->reserver($this->adherent(), $this->edition, $this->centre);
        $second = $this->reservations->reserver($this->adherent(), $this->edition, $this->centre);

        static::mockTime('2026-03-07 10:00:00');
        $this->reservations->expirer();
        self::assertSame(StatutReservation::Disponible, $premier->getStatut(), 'Le délai de 5 jours n\'est pas dépassé.');

        static::mockTime('2026-03-07 10:00:01');
        $this->reservations->expirer();

        self::assertSame(StatutReservation::Expiree, $premier->getStatut());
        self::assertSame(StatutReservation::Disponible, $second->getStatut());
    }

    public function testLAnnulationLibereLExemplaire(): void
    {
        $exemplaire = $this->exemplaire();
        $reservation = $this->reservations->reserver($this->adherent(), $this->edition, $this->centre);

        $this->reservations->annuler($reservation);

        self::assertSame(StatutExemplaire::Disponible, $exemplaire->getStatut());
    }

    public function testPasDeuxReservationsDuMemeDocument(): void
    {
        $adherent = $this->adherent();
        $this->reservations->reserver($adherent, $this->edition, $this->centre);

        $this->expectException(RegleMetierException::class);
        $this->reservations->reserver($adherent, $this->edition, $this->annexe);
    }

    public function testReserverDepuisLAutreSiteDeclencheUnTransfert(): void
    {
        $exemplaire = $this->exemplaire($this->centre);
        $reservation = $this->reservations->reserver($this->adherent(), $this->edition, $this->annexe);

        self::assertSame(StatutExemplaire::EnTransfert, $exemplaire->getStatut());
        self::assertSame(StatutReservation::EnAttente, $reservation->getStatut());

        $this->reservations->recevoirTransfert($exemplaire);

        self::assertSame($this->annexe, $exemplaire->getSiteActuel());
        self::assertSame(StatutExemplaire::MisDeCote, $exemplaire->getStatut());
        self::assertSame(StatutReservation::Disponible, $reservation->getStatut());
    }

    public function testSiLaReservationEstAnnuleeEnRouteLExemplaireRentre(): void
    {
        $exemplaire = $this->exemplaire($this->centre);
        $reservation = $this->reservations->reserver($this->adherent(), $this->edition, $this->annexe);
        $this->reservations->annuler($reservation);

        $this->reservations->recevoirTransfert($exemplaire);
        self::assertSame(StatutExemplaire::EnTransfert, $exemplaire->getStatut());

        $this->reservations->recevoirTransfert($exemplaire);
        self::assertSame($this->centre, $exemplaire->getSiteActuel());
        self::assertSame(StatutExemplaire::Disponible, $exemplaire->getStatut());
        self::assertCount(2, $this->em->getRepository(Transfert::class)->findBy(['exemplaire' => $exemplaire]));
    }

    public function testUnAdherentNAQuUnAbonnementALaFois(): void
    {
        $abonnement = (new Abonnement())->setUtilisateur($this->adherent())->setFormule($this->formule)
            ->setDateDebut(new \DateTimeImmutable('2026-06-01'))->setDateFin(new \DateTimeImmutable('2027-06-01'));

        self::assertCount(1, static::getContainer()->get('validator')->validate($abonnement));
    }
}
